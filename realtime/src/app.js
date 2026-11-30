import { createServer } from 'node:http';
import { timingSafeEqual } from 'node:crypto';
import { fileURLToPath } from 'node:url';
import express from 'express';
import { Server } from 'socket.io';

const DATE_RE = /^\d{4}-\d{2}-\d{2}$/;

/** Mỗi (sân, ngày) là một room: client chỉ nhận cập nhật của lịch mình đang xem. */
export const roomFor = (courtId, date) => `court:${courtId}:${date}`;

function isValidTarget(payload) {
  return Number.isInteger(payload?.court_id) && payload.court_id > 0 && DATE_RE.test(payload?.date ?? '');
}

function safeEqual(a, b) {
  const x = Buffer.from(String(a ?? ''));
  const y = Buffer.from(String(b ?? ''));
  return x.length === y.length && timingSafeEqual(x, y);
}

export function createApp({ secret, corsOrigin = '*' } = {}) {
  if (!secret) throw new Error('REALTIME_SECRET is required');

  const app = express();
  app.use(express.json({ limit: '10kb' }));
  // Trang demo xem lịch sân realtime.
  app.use(express.static(fileURLToPath(new URL('../public', import.meta.url))));

  const httpServer = createServer(app);
  const io = new Server(httpServer, { cors: { origin: corsOrigin } });

  io.on('connection', (socket) => {
    socket.on('subscribe', (payload, ack) => {
      if (!isValidTarget(payload)) return ack?.({ ok: false, error: 'invalid_payload' });
      socket.join(roomFor(payload.court_id, payload.date));
      ack?.({ ok: true });
    });

    socket.on('unsubscribe', (payload, ack) => {
      if (isValidTarget(payload)) socket.leave(roomFor(payload.court_id, payload.date));
      ack?.({ ok: true });
    });
  });

  app.get('/health', (_req, res) => {
    res.json({ status: 'ok', connections: io.engine.clientsCount });
  });

  // Chỉ Laravel (mạng nội bộ) được gọi, xác thực bằng shared secret.
  app.post('/internal/slot-updated', (req, res) => {
    if (!safeEqual(req.get('X-Internal-Secret'), secret)) {
      return res.status(401).json({ error: 'unauthorized' });
    }
    if (!isValidTarget(req.body)) {
      return res.status(422).json({ error: 'invalid_payload' });
    }

    const { court_id, date, status } = req.body;
    io.to(roomFor(court_id, date)).emit('slot:updated', {
      court_id,
      date,
      status,
      at: new Date().toISOString(),
    });

    res.status(202).json({ delivered: true });
  });

  return { app, httpServer, io };
}
