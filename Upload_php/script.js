// Importa o jQuery 
const $ = require("jquery")

// Quando o documento estiver pronto...
$(document).ready(() => {
  // Quando o usuário selecionar um arquivo no input com id="file"
  $("#file").on("change", function () {
    const file = this.files[0] // Pega o primeiro arquivo selecionado
    const fileInfo = $("#fileInfo") // Seleciona a div onde serão exibidas as informações do arquivo

    if (file) {
      // Converte o tamanho do arquivo para megabytes com 2 casas decimais
      const fileSize = (file.size / 1024 / 1024).toFixed(2)
      // Determina o tipo de arquivo (imagem ou vídeo)
      const fileType = file.type.startsWith("image/") ? "Imagem" : "Vídeo"

      // Atualiza a div com as informações do arquivo
      fileInfo
        .html(`
                <strong>Arquivo selecionado:</strong><br>
                <i class="fas fa-file"></i> ${file.name}<br>
                <i class="fas fa-weight-hanging"></i> ${fileSize} MB<br>
                <i class="fas fa-tag"></i> ${fileType}
            `)
        .show() // Exibe a div
    } else {
      // Esconde a div caso nenhum arquivo tenha sido selecionado
      fileInfo.hide()
    }
  })

  // Quando o formulário for enviado
  $("#uploadForm").on("submit", function () {
    const submitBtn = $(this).find('button[type="submit"]') // Seleciona o botão de envio
    const originalText = submitBtn.html() // Salva o texto original do botão

    // Altera o botão para o estado de carregamento e desativa ele
    submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Enviando...').prop("disabled", true)

    // Reativa o botão após 3 segundos (caso ocorra algum erro no backend)
    setTimeout(() => {
      submitBtn.html(originalText).prop("disabled", false)
    }, 3000)
  })

  // Esconde automaticamente qualquer alerta depois de 5 segundos
  setTimeout(() => {
    $(".alert").fadeOut()
  }, 5000)
})

// Abre o modal com a mídia (imagem ou vídeo) e a descrição
function openModal(src, description, type) {
  const modal = document.getElementById("modal")
  const modalMedia = document.getElementById("modalMedia")
  const modalDescription = document.getElementById("modalDescription")

  // Se for imagem, insere uma tag <img> no modal
  if (type === "image") {
    modalMedia.innerHTML = `<img src="${src}" alt="${description}">`
  } else {
    // Se for vídeo, insere uma tag <video> com autoplay
    modalMedia.innerHTML = `
            <video controls autoplay>
                <source src="${src}">
                Seu navegador não suporta vídeo.
            </video>
        `
  }

  // Atualiza a descrição no modal
  modalDescription.textContent = description
  modal.style.display = "block" // Exibe o modal

  // Fecha o modal se o usuário clicar fora do conteúdo
  modal.onclick = (event) => {
    if (event.target === modal) {
      closeModal()
    }
  }
}

// Fecha o modal
function closeModal() {
  const modal = document.getElementById("modal")
  modal.style.display = "none" // Esconde o modal

  // Se tiver um vídeo tocando, pausa ele
  const video = modal.querySelector("video")
  if (video) {
    video.pause()
  }
}

// Pergunta ao usuário se ele realmente quer deletar o arquivo
function confirmDelete(id) {
  if (confirm("Tem certeza que deseja excluir este arquivo? Esta ação não pode ser desfeita.")) {
    // Se confirmar, redireciona para o PHP com o ID do arquivo a ser deletado
    window.location.href = `index.php?delete=${id}`
  }
}

// Escuta o evento de tecla pressionada
document.addEventListener("keydown", (event) => {
  // Se a tecla pressionada for "Escape", fecha o modal
  if (event.key === "Escape") {
    closeModal()
  }
})

