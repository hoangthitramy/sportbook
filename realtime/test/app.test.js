import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { io as connect } from 'socket.io-client';
import { createApp } from '../src/app.js';

const SECRET = 'test-secret';
let server, url;

before(async () => {
  ({ httpServer: server } = createApp({ secret: SECRET }));
  await new Promise((r) => server.listen(0, r));
  url = `http://localhost:${server.address().port}`;
});

after(() => new Promise((r) => server.close(r)));

const push = (body, secret = SECRET) =>
  fetch(`${url}/internal/slot-updated`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Internal-Secret': secret },
    body: JSON.stringify(body),
  });

test('rejects requests without the shared secret', async () => {
  const res = await push({ court_id: 1, date: '2026-12-08' }, 'wrong');
  assert.equal(res.status, 401);
});

test('rejects invalid payloads', async () => {
  const res = await push({ court_id: 'x', date: 'tomorrow' });
  assert.equal(res.status, 422);
});

test('only subscribers of the same court and date receive updates', async () => {
  const a = connect(url);
  const b = connect(url);

  try {
    await a.emitWithAck('subscribe', { court_id: 1, date: '2026-12-08' });
    await b.emitWithAck('subscribe', { court_id: 1, date: '2026-12-09' });

    let bReceived = false;
    b.on('slot:updated', () => { bReceived = true; });

    const received = new Promise((resolve) => a.once('slot:updated', resolve));
    const res = await push({ court_id: 1, date: '2026-12-08', status: 'pending' });
    assert.equal(res.status, 202);

    const msg = await received;
    assert.equal(msg.court_id, 1);
    assert.equal(msg.status, 'pending');

    await new Promise((r) => setTimeout(r, 50));
    assert.equal(bReceived, false);
  } finally {
    a.close();
    b.close();
  }
});
