import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';
import { readFileSync } from 'node:fs';
import { beforeEach, test } from 'node:test';

registerHooks({
    load: (url, contexto, seguir) => (url.endsWith('.json')
        ? { format: 'module', shortCircuit: true, source: `export default ${readFileSync(new URL(url), 'utf8')}` }
        : seguir(url, contexto)),
});

const { cidadesProximas, SemLocal } = await import('../../resources/js/localizacao.js');

const navegador = (responder, seguro = true) => {
    globalThis.window = { isSecureContext: seguro };
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { geolocation: responder && { getCurrentPosition: responder } } });
};
const em = (latitude, longitude, accuracy = 50) => navegador((certo) => certo({ coords: { latitude, longitude, accuracy } }));
const recusa = (trecho) => (erro) => erro instanceof SemLocal && erro.message.includes(trecho);

beforeEach(() => em(-27.634, -52.274));

test('traz as cidades mais proximas, da mais perto para a mais longe', async () => {
    const cidades = await cidadesProximas(3);

    assert.equal(cidades.length, 3);
    assert.deepEqual([cidades[0].nome, cidades[0].uf], ['Erechim', 'RS']);
    assert.ok(cidades[0].km < 5 && cidades[0].km <= cidades[1].km && cidades[1].km <= cidades[2].km);
});

test('atravessa a divisa do estado', async () => {
    em(-27.24, -52.03);
    assert.ok(new Set((await cidadesProximas(20)).map((c) => c.uf)).size > 1);
});

test('fora do brasil avisa em vez de sugerir', async () => {
    em(48.85, 2.35);
    await assert.rejects(cidadesProximas(), recusa('fora do Brasil'));
});

test('posicao imprecisa e recusada', async () => {
    em(-27.634, -52.274, 200_000);
    await assert.rejects(cidadesProximas(), recusa('Não foi possível'));
});

test('cada recusa do navegador tem a sua mensagem', async () => {
    for (const [codigo, trecho] of [[1, 'bloqueada'], [2, 'Não foi possível'], [3, 'demorou'], [9, 'Não foi possível']]) {
        navegador((certo, errado) => errado({ code: codigo }));
        await assert.rejects(cidadesProximas(), recusa(trecho));
    }
});

test('sem https ou sem suporte nem pergunta', async () => {
    navegador(() => assert.fail(), false);
    await assert.rejects(cidadesProximas(), recusa('https'));
    navegador(undefined);
    await assert.rejects(cidadesProximas(), recusa('não informa'));
});
