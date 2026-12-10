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