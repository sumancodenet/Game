import roundEngine from '../services/roundEngine.js';

export default function setupSocket(io) {
  roundEngine.setIO(io);
  io.on('connection', function(socket) {
    socket.on('chat:send', function(data) { io.emit('chat:new', data); });
    socket.on('disconnect', function() {});
  });
}