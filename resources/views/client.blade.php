<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Watch Room: {{ $room }}</title>
</head>
<body>
    <h1>Watch Room: {{ $room }}</h1>
    <video id="remoteVideo" autoplay playsinline controls></video>

    <script>
        const room = @json($room);
        const socket = new WebSocket('ws://localhost:8080');
        let peerConnection;

        // Send login message on connection open
        socket.onopen = () => {
            socket.send(JSON.stringify({ type: 'login', name: 'viewer', room }));
        };

        // Handle incoming signaling messages
        socket.onmessage = async (event) => {
            const data = JSON.parse(event.data);
            console.log('Received signaling message:', data);

            if (data.type === 'offer' && data.offer) {
                await handleOffer(data.offer, data.broadcasterId);
            } else if (data.type === 'candidate') {
                if (peerConnection) {
                    try {
                        await peerConnection.addIceCandidate(new RTCIceCandidate(data.candidate));
                    } catch (e) {
                        console.error('Error adding received ICE candidate', e);
                    }
                }
            }
        };

        async function handleOffer(offer, broadcasterId) {
            peerConnection = new RTCPeerConnection();

            // When remote track arrives, set video srcObject to received stream
            peerConnection.ontrack = (event) => {
                console.log('Remote track received:', event.streams[0]);
                document.getElementById('remoteVideo').srcObject = event.streams[0];
            };

            // Send any ICE candidates to signaling server
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    socket.send(JSON.stringify({
                        type: 'candidate',
                        candidate: event.candidate,
                        broadcasterId,
                        room,
                    }));
                }
            };

            // Set remote description with the received offer SDP
            await peerConnection.setRemoteDescription(new RTCSessionDescription(offer));

            // Create and set local SDP answer
            const answer = await peerConnection.createAnswer();
            await peerConnection.setLocalDescription(answer);

            // Send answer back to broadcaster via signaling server
            socket.send(JSON.stringify({
                type: 'answer',
                answer,
                broadcasterId,
                room,
            }));
        }
    </script>
</body>
</html>
