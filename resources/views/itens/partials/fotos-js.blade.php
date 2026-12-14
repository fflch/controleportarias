{{-- Fotos do registro (itens/create e itens/edit): câmera ou arquivos, prévia e campos
     ocultos fotos[] com as imagens em data URL. Antes de anexar, cada imagem é reduzida
     no navegador (lado maior até FOTO_LADO_MAXIMO px; fica o formato que resultar menor,
     JPEG ou PNG) para economizar banda e disco. --}}
<script>
const FOTO_LADO_MAXIMO = 1600;
const FOTO_QUALIDADE = 0.85;

let stream = null;
let fotosParaEnviar = @json(old('fotos', []));

function atualizarPreviews() {
    const container = document.getElementById('preview-fotos');
    const hidden = document.getElementById('fotos-hidden');
    container.innerHTML = '';
    hidden.innerHTML = '';

    fotosParaEnviar.forEach((src, i) => {
        const div = document.createElement('div');
        div.className = 'foto-thumb';
        div.innerHTML = `
            <img src="${src}" alt="Foto">
            <button type="button" class="btn btn-danger foto-thumb-remove"
                onclick="removerFoto(${i})">✕</button>`;
        container.appendChild(div);

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'fotos[]';
        input.value = src;
        hidden.appendChild(input);
    });
}

function removerFoto(index) {
    fotosParaEnviar.splice(index, 1);
    atualizarPreviews();
}

// Desenha a imagem (ou o vídeo) num canvas com o lado maior limitado a
// FOTO_LADO_MAXIMO. O fundo branco é para o JPEG, que não tem transparência
// (um PNG transparente ficaria preto).
function desenharReduzido(origem, largura, altura, fundoBranco) {
    const escala = Math.min(1, FOTO_LADO_MAXIMO / Math.max(largura, altura));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(largura * escala);
    canvas.height = Math.round(altura * escala);
    const ctx = canvas.getContext('2d');
    if (fundoBranco) {
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    ctx.drawImage(origem, 0, 0, canvas.width, canvas.height);
    return canvas;
}

function reduzirParaJpeg(origem, largura, altura) {
    return desenharReduzido(origem, largura, altura, true).toDataURL('image/jpeg', FOTO_QUALIDADE);
}

// Lê o arquivo e devolve a menor data URL entre as opções válidas:
// - JPEG reduzido (bom para fotos);
// - PNG reduzido, quando o original é PNG (capturas de tela costumam ficar menores assim);
// - o próprio original, quando já está dentro do tamanho máximo.
function lerArquivoReduzido(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = reject;
        reader.onload = e => {
            const original = e.target.result;
            const img = new Image();
            img.onerror = () => reject(new Error('imagem inválida'));
            img.onload = () => {
                const largura = img.naturalWidth, altura = img.naturalHeight;
                const opcoes = [reduzirParaJpeg(img, largura, altura)];
                if (original.startsWith('data:image/png')) {
                    opcoes.push(desenharReduzido(img, largura, altura, false).toDataURL('image/png'));
                }
                if (Math.max(largura, altura) <= FOTO_LADO_MAXIMO) {
                    opcoes.push(original);
                }
                resolve(opcoes.reduce((menor, atual) => atual.length < menor.length ? atual : menor));
            };
            img.src = original;
        };
        reader.readAsDataURL(file);
    });
}

function adicionarArquivos() {
    const input = document.getElementById('arquivo');
    const arquivos = Array.from(input.files);
    input.value = ''; // permite escolher o mesmo arquivo de novo

    // mantém a ordem em que os arquivos foram escolhidos
    Promise.allSettled(arquivos.map(lerArquivoReduzido)).then(resultados => {
        const invalidos = [];
        resultados.forEach((r, i) => {
            if (r.status === 'fulfilled') {
                fotosParaEnviar.push(r.value);
            } else {
                invalidos.push(arquivos[i].name);
            }
        });
        atualizarPreviews();
        if (invalidos.length) {
            alert('Não foi possível ler como imagem: ' + invalidos.join(', '));
        }
    });
}

function ligarWebcam() {
    navigator.mediaDevices.getUserMedia({ video: true, audio: false })
        .then(s => {
            stream = s;
            const video = document.getElementById('video');
            video.srcObject = s;
            video.classList.remove('d-none');
            document.getElementById('btnTirar').disabled = false;
        })
        .catch(() => alert('Não foi possível acessar a webcam'));
}

function pararWebcam() {
    if (stream) {
        stream.getTracks().forEach(t => t.stop());
        document.getElementById('video').srcObject = null;
        document.getElementById('video').classList.add('d-none');
        document.getElementById('btnTirar').disabled = true;
    }
}

function tirarFoto() {
    const video = document.getElementById('video');
    fotosParaEnviar.push(reduzirParaJpeg(video, video.videoWidth, video.videoHeight));
    atualizarPreviews();
    pararWebcam();
}

window.addEventListener('beforeunload', pararWebcam);

// Restaura as fotos já anexadas quando o form volta com erro de validação
atualizarPreviews();
</script>
