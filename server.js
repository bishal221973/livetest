import { WebSocketServer } from "ws";

const wss = new WebSocketServer({ port: 8080 });

const rooms = new Map();

wss.on("connection", (ws) => {
    ws.id = Math.random().toString(36).substr(2, 9); // unique ID for each client
    ws.room = null;
    ws.name = null;

    ws.on("message", (message) => {
        let data;

        try {
            data = JSON.parse(message);
        } catch {
            console.error("Invalid JSON:", message);
            return;
        }

        if (data.type === "login") {
            ws.name = data.name;
            ws.room = data.room;
            if (!rooms.has(ws.room)) rooms.set(ws.room, new Set());
            rooms.get(ws.room).add(ws);
            console.log(`${ws.name} joined room ${ws.room}`);

            // If broadcaster, notify all viewers they can watch
            if (ws.name === "broadcaster") {
                rooms.get(ws.room).forEach((client) => {
                    if (client !== ws && client.readyState === ws.OPEN) {
                        client.send(
                            JSON.stringify({ type: "broadcasterReady" })
                        );
                    }
                });
            }

            if (ws.name === "viewer") {
                // Notify broadcaster about new viewer
                rooms.get(ws.room).forEach((client) => {
                    if (
                        client.name === "broadcaster" &&
                        client.readyState === ws.OPEN
                    ) {
                        client.send(
                            JSON.stringify({ type: "watcher", viewerId: ws.id })
                        );
                    }
                });
            }
            return;
        }

        // Relay signaling messages within the same room
        const clients = rooms.get(ws.room) || new Set();

        clients.forEach((client) => {
            if (client !== ws && client.readyState === ws.OPEN) {
                // Only relay if target matches client id or broadcast to all if no target
                if (
                    !data.target ||
                    data.target === client.id ||
                    data.viewerId === client.id ||
                    data.broadcasterId === client.id
                ) {
                    client.send(message);
                }
            }
        });
    });

    ws.on("close", () => {
        if (ws.room && rooms.has(ws.room)) {
            rooms.get(ws.room).delete(ws);
            if (rooms.get(ws.room).size === 0) rooms.delete(ws.room);
        }
        console.log(`${ws.name || "client"} disconnected from room ${ws.room}`);
    });
});

console.log("WebSocket server running on ws://localhost:8080");
