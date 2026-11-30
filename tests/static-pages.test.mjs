import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import vm from 'node:vm';
import test from 'node:test';

async function page(name) {
  return readFile(new URL('../' + name, import.meta.url), 'utf8');
}

for (const name of ['agent-consent.html', 'booking-change.html']) {
  test(name + ': every inline script parses', async () => {
    const html = await page(name);
    const scripts = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)].map(match => match[1]);
    assert.ok(scripts.length > 0, 'page must contain the expected inline client script');
    for (const script of scripts) assert.doesNotThrow(() => new vm.Script(script));
    assert.match(html, /name="referrer" content="no-referrer"/i);
    assert.match(html, /noindex,nofollow/i);
  });
}

test('consent page never renders or offers to copy a bearer token', async () => {
  const html = await page('agent-consent.html');
  assert.match(html, /pendingToken/);
  assert.match(html, /history\.replaceState/);
  assert.match(html, /action:'details'/);
  assert.match(html, /action:'confirm'/);
  assert.match(html, /Wróć do rozmowy z asystentem/);
  assert.match(html, /Вернись в чат с ассистентом/);
  assert.doesNotMatch(html, /id="token"|id="copy"|skopiuj.*token|copy.*token|скопируй.*токен|копировать.*токен/i);
  assert.doesNotMatch(html, /history\.back/);
  assert.match(html, /booking\.psychologwroclaw\.org\/api\/agent-checkout/);\n  assert.match(html, /host === 'booking\.psychologwroclaw\.org'/);\n  assert.doesNotMatch(html, /[?&](?:token|pendingToken)=/i);
});

test('booking-change page sends its fragment token only in POST bodies', async () => {
  const html = await page('booking-change.html');
  assert.match(html, /location\.hash/);
  assert.match(html, /history\.replaceState/);
  assert.match(html, /JSON\.stringify\(\{action,token/);
  assert.match(html, /booking\.psychologwroclaw\.org/);\n  assert.match(html, /booking-backend-kappa-drab\.vercel\.app/);
  assert.match(html, /Выбери свободную дату и время/);
  assert.doesNotMatch(html, /Выберите|Вашу запись|Ваше время/);
  assert.doesNotMatch(html, /[?&](?:token|change_token)=/i);
});
