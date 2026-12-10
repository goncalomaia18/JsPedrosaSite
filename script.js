// Abrir e fechar menu no telemóvel
function toggleMenu() {
    const menu = document.getElementById('menu-principal');
    menu.classList.toggle('ativo');
}

// Gestão do Aviso de Cookies
function aceitarCookies() {
    localStorage.setItem('cookiesAceitesJSPedrosa', 'true');
    document.getElementById('cookie-banner').style.display = 'none';
}

window.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('cookiesAceitesJSPedrosa') === 'true') {
        const banner = document.getElementById('cookie-banner');
        if (banner) banner.style.display = 'none';
    }
});

// Enviar formulário de marcação de visita diretamente para o WhatsApp da loja
function enviarPedidoVisita(evento) {
    evento.preventDefault();

    const nome = document.getElementById('nome').value;
    const telefone = document.getElementById('telefone').value;
    const interesse = document.getElementById('interesse').value;
    const data = document.getElementById('data').value || 'A combinar';

    const mensagem = `Olá JSPedrosa! Gostaria de marcar uma visita à loja.%0A%0A` +
                     `*Nome:* ${nome}%0A` +
                     `*Contacto:* ${telefone}%0A` +
                     `*Interesse:* ${interesse}%0A` +
                     `*Preferência:* ${data}`;

    window.open(`https://wa.me/351913590953?text=${mensagem}`, '_blank');
}

//admin
async function carregarFotosShowroom() {
    const pagina = document.body.getAttribute('data-pagina');
    if (!pagina) return;

    // Helper para ir buscar o JSON de uma secção
    async function obterFotos(seccao) {
        try {
            const res = await fetch(`dados/${seccao}.json?v=${Date.now()}`);
            if (!res.ok) return [];
            const data = await res.json();
            return data.fotos || [];
        } catch {
            return [];
        }
    }

    // 1. Divisões e Coleção JSPEDROSA (substitui a galeria)
    if (['quartos', 'salas', 'halls', 'escritorio', 'jspedrosa'].includes(pagina)) {
        const fotos = await obterFotos(pagina);
        const galeria = document.querySelector('.galeria-ambientes');
        if (galeria && fotos.length > 0) {
            galeria.innerHTML = fotos.map(src => `
                <div class="foto-ambiente"><img src="${src}" alt="Ambiente JSPedrosa"></div>
            `).join('');
        }
    }

    // 2. Página Inicial (2 zonas separadas)
    if (pagina === 'inicio') {
        const fotosHero = await obterFotos('inicio_hero');
        if (fotosHero[0]) {
            document.querySelector('.hero').style.backgroundImage = 
                `linear-gradient(rgba(68, 1, 21, 0.55), rgba(43, 0, 13, 0.7)), url('${fotosHero[0]}')`;
        }
        const fotosJsp = await obterFotos('inicio_jsp');
        if (fotosJsp[0]) {
            const imgJsp = document.querySelector('.jspedrosa-img img');
            if (imgJsp) imgJsp.src = fotosJsp[0];
        }
    }

    // 3. Decoração & Têxteis (4 sub-galerias)
    if (pagina === 'decoracao') {
        const subseccoes = [
            { id: 'cortinas', json: 'decoracao_cortinas' },
            { id: 'tapetes', json: 'decoracao_tapetes' },
            { id: 'ripados', json: 'decoracao_ripados' },
            { id: 'iluminacao', json: 'decoracao_iluminacao' }
        ];
        for (const sub of subseccoes) {
            const fotos = await obterFotos(sub.json);
            const galeria = document.querySelector(`#${sub.id} .decoracao-galeria`);
            if (galeria && fotos.length > 0) {
                galeria.innerHTML = fotos.map(src => `<img src="${src}" alt="${sub.id}">`).join('');
            }
        }
    }

    // 4. A Loja & Sobre Nós (2 zonas separadas)
    if (pagina === 'loja') {
        const fotosShowroom = await obterFotos('loja_showroom');
        const galeria = document.querySelector('.galeria-ambientes');
        if (galeria && fotosShowroom.length > 0) {
            galeria.innerHTML = fotosShowroom.map(src => `
                <div class="foto-ambiente"><img src="${src}" alt="Showroom JSPedrosa"></div>
            `).join('');
        }
        const fotosSobre = await obterFotos('loja_sobre');
        if (fotosSobre[0]) {
            const imgSobre = document.querySelector('.historia-img img');
            if (imgSobre) imgSobre.src = fotosSobre[0];
        }
    }
}

document.addEventListener('DOMContentLoaded', carregarFotosShowroom);