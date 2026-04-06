const { createServer } = require('http');
const { Server }       = require('socket.io');
const Redis            = require('ioredis');

const httpServer = createServer();
const io         = new Server(httpServer, {
    cors: { origin: process.env.APP_URL || 'http://localhost:8000' },
});

const subscriber = new Redis({
    host: process.env.REDIS_HOST || '127.0.0.1',
    port: process.env.REDIS_PORT || 6379,
});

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
    console.log(`Order #${data.order_id} → ${data.status} (customer #${data.customer_id})`);

    // Emit only to the room for this customer
    io.to(`customer.${data.customer_id}`).emit('order.status.updated', data);
});

io.on('connection', (socket) => {
    console.log(`Client connected: ${socket.id}`);

    // Client sends their customer_id immediately after connecting
    socket.on('subscribe', (customerId) => {
        const room = `customer.${parseInt(customerId, 10)}`;
        socket.join(room);
        console.log(`Socket ${socket.id} joined room ${room}`);
    });

    socket.on('disconnect', () => {
        console.log(`Client disconnected: ${socket.id}`);
    });
});

const PORT = process.env.SOCKET_PORT || 3000;
httpServer.listen(PORT, () => {
    console.log(`Socket.io server running on port ${PORT}`);
});
