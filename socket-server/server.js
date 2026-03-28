const { createServer } = require('http');
const { Server }       = require('socket.io');
const Redis            = require('ioredis');

const httpServer = createServer();
const io         = new Server(httpServer, {
    cors: { origin: '*' },
});

const subscriber = new Redis({ host: '127.0.0.1', port: 6379 });

subscriber.subscribe('order.status.updated', (err) => {
    if (err) {
        console.error('Failed to subscribe to Redis channel:', err);
        process.exit(1);
    }
    console.log('Subscribed to Redis channel: order.status.updated');
});

subscriber.on('message', (channel, message) => {
    if (channel !== 'order.status.updated') return;

    const data = JSON.parse(message);
    console.log(`Order #${data.order_id} status changed to: ${data.status}`);

    // Broadcast to all connected clients
    io.emit('order.status.updated', data);
});

io.on('connection', (socket) => {
    console.log(`Client connected: ${socket.id}`);

    socket.on('disconnect', () => {
        console.log(`Client disconnected: ${socket.id}`);
    });
});

const PORT = 3000;
httpServer.listen(PORT, () => {
    console.log(`Socket.io server running on port ${PORT}`);
});
