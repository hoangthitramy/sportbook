import { createApp } from './app.js';

const port = Number(process.env.PORT ?? 3001);
const { httpServer, io } = createApp({
  secret: process.env.REALTIME_SECRET,
  corsOrigin: process.env.CORS_ORIGIN ?? '*',
});

httpServer.listen(port, () => {
  console.log(`[realtime] listening on :${port}`);
});

const shutdown = () => {
  console.log('[realtime] shutting down');
  io.close(() => process.exit(0));
};
process.on('SIGTERM', shutdown);
process.on('SIGINT', shutdown);
