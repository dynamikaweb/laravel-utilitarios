export class SemLocal extends Error {}

const PRECISAO_MINIMA = 100_000;
const FORA_DO_BRASIL_KM = 300;

const ERROS = {
    1: 'A localização está bloqueada para este site. Libere nas permissões do navegador ou busque pelo nome ou município.',
    2: 'Não foi possível descobrir onde você está agora. Tente de novo ou busque pelo nome ou município.',
    3: 'A localização demorou demais para responder. Tente de novo ou busque pelo nome ou município.',
};

function posicao() {
    if (!window.isSecureContext) throw new SemLocal('O navegador só libera a localização em endereço seguro (https). Busque pelo nome ou município.');
    if (!navigator.geolocation) throw new SemLocal('Este navegador não informa a localização. Busque pelo nome ou município.');

    return new Promise((resolve, reject) => navigator.geolocation.getCurrentPosition(
        ({ coords }) => (coords.accuracy > PRECISAO_MINIMA ? reject(new SemLocal(ERROS[2])) : resolve(coords)),
        (e) => reject(new SemLocal(ERROS[e.code] ?? ERROS[2])),
        { maximumAge: 10 * 60 * 1000, timeout: 15000 },
    ));
}

const rad = (graus) => (graus * Math.PI) / 180;

function distanciaKm(lat1, lon1, lat2, lon2) {
    const a = Math.sin(rad(lat2 - lat1) / 2) ** 2 + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(rad(lon2 - lon1) / 2) ** 2;

    return 12742 * Math.asin(Math.sqrt(a));
}

export async function cidadesProximas(quantas = 6) {
    const { latitude, longitude } = await posicao();
    const { default: municipios } = await import('../../dados/municipios.json');

    const cidades = Object.entries(municipios)
        .flatMap(([uf, lista]) => lista.map(([nome, lat, lon]) => ({ nome, uf, km: distanciaKm(latitude, longitude, lat, lon) })))
        .sort((a, b) => a.km - b.km)
        .slice(0, quantas);

    if (cidades[0].km > FORA_DO_BRASIL_KM) throw new SemLocal('Parece que você está fora do Brasil. Busque pelo nome ou município.');

    return cidades;
}
