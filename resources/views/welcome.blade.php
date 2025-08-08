<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Broadcast Room: {{ $room }}</title>
</head>
<body>
    <h1>Broadcast Room: {{ $room }}</h1>
    <video id="localVideo" autoplay muted playsinline></video>

    <script>
        const room = @json($room);
        const socket = new WebSocket('ws://localhost:8080');
        let localStream;
        let peerConnection;
        let viewers = {};

        socket.onopen = () => {
            socket.send(JSON.stringify({ type: 'login', name: 'broadcaster', room }));
            startBroadcast();
        };

        socket.onmessage = async (event) => {
            const data = JSON.parse(event.data);

            if (data.type === 'watcher' && data.viewerId) {
                // New viewer connected, create offer for them
                await createOffer(data.viewerId);
            } else if (data.type === 'answer' && data.viewerId) {
                // Receive answer from viewer
                const pc = viewers[data.viewerId];
                if (pc) {
                    await pc.setRemoteDescription(new RTCSessionDescription(data.answer));
                }
            } else if (data.type === 'candidate' && data.viewerId) {
                // Receive ICE candidate from viewer
                const pc = viewers[data.viewerId];
                if (pc) {
                    await pc.addIceCandidate(new RTCIceCandidate(data.candidate));
                }
            }
        };

        async function startBroadcast() {
            localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            document.getElementById('localVideo').srcObject = localStream;
        }

        async function createOffer(viewerId) {
            const pc = new RTCPeerConnection();
            viewers[viewerId] = pc;

            localStream.getTracks().forEach(track => pc.addTrack(track, localStream));

            pc.onicecandidate = (event) => {
                if (event.candidate) {
                    socket.send(JSON.stringify({
                        type: 'candidate',
                        candidate: event.candidate,
                        viewerId,
                        room,
                    }));
                }
            };

            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);

            socket.send(JSON.stringify({
                type: 'offer',
                offer,
                viewerId,
                room,
            }));
        }
    </script>
</body>
</html>
