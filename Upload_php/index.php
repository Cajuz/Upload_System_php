<?php
session_start(); // Inicia a sessão 

// Criar o diretório 'uploads' se ele não existir
if (!file_exists('uploads')) {
    mkdir('uploads');
}

// Lógica para enviar arquivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $uploadDir = 'uploads/'; // Diretório de destino
    $description = $_POST['description'] ?? ''; // Descrição enviada pelo formulário
    $file = $_FILES['file']; // Arquivo enviado

    // Lista com o formato de arquivos permitidos
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm', 'video/ogg'];

    if (in_array($file['type'], $allowedTypes)) {
        // Renomeia o arquivo com timestamp ( quantidade de segundos desde 1 de janeiro de 1970 até o momento do upload) - resultado: "1700000000_nomeoriginal.jpg"
        // Isso evita conflito de nomes
        $fileName = time() . '_' . basename($file['name']);
        $uploadPath = $uploadDir . $fileName; // Caminho final do arquivo

        // Move o arquivo para o diretório final
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            // Recupera os arquivos anteriores
            $uploads = getUploads();
            
            // Adiciona o novo arquivo ao array que vai para o JSON
            $uploads[] = [
                'id' => uniqid(), // ID único do upload 
                'filename' => $fileName,
                'original_name' => $file['name'],
                'description' => $description,
                'type' => $file['type'],
                'upload_date' => date('Y-m-d H:i:s'),
                'path' => $uploadPath
            ];
            
            // Salva no JSON
            saveUploads($uploads);

            // Mensagens de interação
            $_SESSION['success'] = 'Arquivo enviado com sucesso!';
        } else {
            $_SESSION['error'] = 'Erro ao fazer upload do arquivo.';
        }
    } else {
        $_SESSION['error'] = 'Apenas imagens e vídeos são permitidos.';
    }

    // Redireciona de volta para a página principal
    header('Location: index.php');
    exit;
}

// Lógica para deletar arquivo
if (isset($_GET['delete'])) {
    $uploads = getUploads(); // Carrega os arquivos
    $deleteId = $_GET['delete']; // Busca pelo ID do upload 

    foreach ($uploads as $key => $upload) {
        if ($upload['id'] === $deleteId) {
            // Remove o arquivo físico
            if (file_exists($upload['path'])) {
                unlink($upload['path']);
            }
            // Remove do array
            unset($uploads[$key]);
            break;
        } else{
        'Erro ao remover o arquivo! ';
    }
    }

    // Salva o array atualizado no JSON
    saveUploads(array_values($uploads));

    // Mensagem de sucesso
    $_SESSION['success'] = 'Arquivo removido com sucesso!';
    header('Location: index.php');
    exit;
}

// Função para carregar os uploads do arquivo JSON
function getUploads() {
    $file = 'uploads.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true) ?: [];
    }
    return [];
}

// Função para salvar uploads no arquivo JSON
function saveUploads($uploads) {
    file_put_contents('uploads.json', json_encode($uploads, JSON_PRETTY_PRINT));
}

// Carrega os uploads para exibição
$uploads = getUploads();

?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Upload - Imagens e Vídeos</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-cloud-upload-alt"></i> Sistema de Upload</h1>
            <p>Faça upload de imagens e vídeos com descrições</p>
        </header>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Upload Form -->
        <div class="upload-section">
            <h2><i class="fas fa-plus"></i> Novo Upload</h2>
            <form id="uploadForm" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="file">
                        <i class="fas fa-file-upload"></i> Selecionar Arquivo
                    </label>
                    <input type="file" id="file" name="file" accept="image/*,video/*" required>
                    <div class="file-info" id="fileInfo"></div>
                </div>
                
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-comment"></i> Descrição
                    </label>
                    <textarea id="description" name="description" placeholder="Digite uma descrição para o arquivo..." rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Fazer Upload
                </button>
            </form>
        </div>

        <!-- Uploads Gallery -->
        <div class="gallery-section">
            <h2><i class="fas fa-images"></i> Arquivos Enviados (<?php echo count($uploads); ?>)</h2>
            
            <?php if (empty($uploads)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <p>Nenhum arquivo foi enviado ainda.</p>
                </div>
            <?php else: ?>
                <div class="gallery">
                    <?php foreach (array_reverse($uploads) as $upload): ?>
                        <div class="gallery-item" data-type="<?php echo strpos($upload['type'], 'image') !== false ? 'image' : 'video'; ?>">
                            <div class="media-container">
                                <?php if (strpos($upload['type'], 'image') !== false): ?>
                                    <img src="<?php echo $upload['path']; ?>" alt="<?php echo htmlspecialchars($upload['description']); ?>" onclick="openModal('<?php echo $upload['path']; ?>', '<?php echo htmlspecialchars($upload['description']); ?>', 'image')">
                                <?php else: ?>
                                    <video controls onclick="openModal('<?php echo $upload['path']; ?>', '<?php echo htmlspecialchars($upload['description']); ?>', 'video')">
                                        <source src="<?php echo $upload['path']; ?>" type="<?php echo $upload['type']; ?>">
                                        Seu navegador não suporta vídeo.
                                    </video>
                                <?php endif; ?>
                                
                                <div class="media-overlay">
                                    <button class="btn-view" onclick="openModal('<?php echo $upload['path']; ?>', '<?php echo htmlspecialchars($upload['description']); ?>', '<?php echo strpos($upload['type'], 'image') !== false ? 'image' : 'video'; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-delete" onclick="confirmDelete('<?php echo $upload['id']; ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($upload['original_name']); ?></h3>
                                <p class="description"><?php echo htmlspecialchars($upload['description']); ?></p>
                                <div class="meta">
                                    <span class="date">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($upload['upload_date'])); ?>
                                    </span>
                                    <span class="type">
                                        <i class="fas fa-<?php echo strpos($upload['type'], 'image') !== false ? 'image' : 'video'; ?>"></i>
                                        <?php echo strpos($upload['type'], 'image') !== false ? 'Imagem' : 'Vídeo'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div id="modalMedia"></div>
            <div id="modalDescription"></div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="script.js"></script>
</body>
</html>
