<?php
require_once __DIR__ . '/connection/connect.php';
require_once __DIR__ . '/functions/product_functions.php';

$db = new Database();
$pdo = $db->conectar();

if ($pdo === null) {
    die("Error de conexión a la base de datos");
}

$accion = $_GET['accion'] ?? 'menu';
$mensaje = '';

// Directorio donde se almacenarán los archivos físicos de imagen
$directorio_destino = 'imagen_cargada/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CAPTURA DE DATOS DEL FORMULARIO
    $id_libro = trim($_POST['id_libro'] ?? '');
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $anio_publicacion = trim($_POST['anio_publicacion'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $idioma = trim($_POST['idioma'] ?? '');

    // CREAR LIBRO
    if (isset($_POST['crear'])) {
        if ($id_libro !== '' && $titulo !== '') {
            $subida_valida = false;
            $nombre_imagen = '';

            // Verificar si se seleccionó un archivo sin errores del sistema
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $nombre_original = $_FILES['imagen']['name'];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                $peso_archivo = $_FILES['imagen']['size'];
                $peso_maximo = 2 * 1024 * 1024; // Límite estricto de 2 Megabytes

                if (!in_array($extension, $extensiones_permitidas)) {
                    $mensaje = "Error: El formato de imagen no es válido. Solo se permite JPG, PNG y WEBP.";
                } elseif ($peso_archivo > $peso_maximo) {
                    $mensaje = "Error: La imagen es demasiado pesada. El límite máximo es de 2 MB.";
                } else {
                    $nombre_imagen = basename($nombre_original);
                    $ruta_completa = $directorio_destino . $nombre_imagen;

                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_completa)) {
                        $subida_valida = true;
                    } else {
                        $mensaje = "Error: No se pudo guardar el archivo físico en el servidor.";
                    }
                }
            } else {
                $mensaje = "Error: La imagen de portada es obligatoria para registrar un nuevo libro.";
            }

            // Inserción en la Base de Datos si el archivo fue correcto
            if ($subida_valida) {
                $ok = insertarLibro($pdo, $id_libro, $titulo, $autor, $editorial, $anio_publicacion, $genero, $idioma, $nombre_imagen);
                $mensaje = $ok ? "Libro creado correctamente" : "Error al registrar el libro en la base de datos.";
            }
        } else {
            $mensaje = "El ID y el título son obligatorios";
        }
    }

    // ACTUALIZAR LIBRO
    if (isset($_POST['actualizar'])) {
        if ($id_libro !== '' && $titulo !== '') {
            // Buscamos el registro actual para saber qué imagen tiene asignada
            $libro_actual = obtenerLibroPorId($pdo, $id_libro);
            $nombre_imagen = $libro_actual['imagen'] ?? '';
            $subida_valida = true;

            // Procesar nueva imagen solo si el usuario seleccionó un archivo nuevo
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $nombre_original = $_FILES['imagen']['name'];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                $peso_archivo = $_FILES['imagen']['size'];
                $peso_maximo = 2 * 1024 * 1024;

                if (!in_array($extension, $extensiones_permitidas)) {
                    $mensaje = "Error: El formato de la nueva imagen no es válido.";
                    $subida_valida = false;
                } elseif ($peso_archivo > $peso_maximo) {
                    $mensaje = "Error: La nueva imagen excede el límite de 2 MB.";
                    $subida_valida = false;
                } else {
                    $nombre_imagen = basename($nombre_original);
                    $ruta_completa = $directorio_destino . $nombre_imagen;
                    move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_completa);
                }
            }

            // Actualización de datos
            if ($subida_valida) {
                $ok = actualizarLibro($pdo, $id_libro, $titulo, $autor, $editorial, $anio_publicacion, $genero, $idioma, $nombre_imagen);
                $mensaje = $ok ? "Libro actualizado correctamente" : "No se pudo actualizar el libro o no hubo cambios.";
            }
        } else {
            $mensaje = "Datos inválidos";
        }
    }

    // ELIMINAR LIBRO
    elseif (isset($_POST['eliminar'])) {
        $id_libro = trim($_POST['id_libro'] ?? '');
        $ok = eliminarLibro($pdo, $id_libro);
        $mensaje = $ok ? "Libro eliminado correctamente" : "No se encontró el libro";
    }
}

// LISTAR LIBROS
if ($accion === "listar") {
    $libros = obtenerTodosLosLibros($pdo);
}

// BUSCAR LIBRO PARA EDITAR
$libro_editar = null;
if ($accion === 'editar_form') {
    $id_buscar = trim($_GET['id_libro'] ?? '');
    if ($id_buscar !== '') {
        $libro_editar = obtenerLibroPorId($pdo, $id_buscar);
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Libros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-light">

    <div class="container py-4">
        <h1 class="mb-4 text-center">CRUD de Libros</h1>

        <?php if ($mensaje): ?>
            <div class="alert <?= strpos($mensaje, 'Error') === 0 ? 'alert-danger' : 'alert-info' ?> shadow-sm">
                <?= $mensaje ?>
            </div>
            <a href="?accion=menu" class="btn btn-secondary">Volver al menú</a>
        <?php else: ?>

            <?php if ($accion === 'menu'): ?>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Seleccione una opción:</h5>
                        <ul class="list-group">
                            <li class="list-group-item"><a href="?accion=listar" class="text-decoration-none"><i class="fa-solid fa-list me-2"></i>Listar libros</a></li>
                            <li class="list-group-item"><a href="?accion=crear_form" class="text-decoration-none"><i class="fa-solid fa-plus me-2"></i>Crear libro</a></li>
                            <li class="list-group-item"><a href="?accion=editar_form" class="text-decoration-none"><i class="fa-solid fa-pen me-2"></i>Actualizar libro</a></li>
                            <li class="list-group-item"><a href="?accion=eliminar_form" class="text-decoration-none"><i class="fa-solid fa-trash me-2"></i>Eliminar libro</a></li>
                        </ul>
                    </div>
                </div>

            <?php elseif ($accion === 'listar'): ?>
                <h2 class="mb-3">Listado de Libros</h2>
                <?php if (count($libros ?? []) > 0): ?>
                    <table class="table table-striped table-hover table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 80px;">Imagen</th>
                                <th>ID Libro</th>
                                <th>Título</th>
                                <th>Autor</th>
                                <th>Editorial</th>
                                <th>Año</th>
                                <th>Género</th>
                                <th>Idioma</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($libros ?? [] as $l): ?>
                                <tr>
                                    <td class="text-center">
                                        <?php if (!empty($l['imagen'])): ?>
                                            <img src="imagen_cargada/<?= htmlspecialchars($l['imagen']) ?>" alt="Portada" style="width: 50px; height: 70px; object-fit: cover;" class="img-thumbnail">
                                        <?php else: ?>
                                            <span class="text-muted small">Sin foto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($l['id_libro']) ?></td>
                                    <td><?= htmlspecialchars($l['titulo']) ?></td>
                                    <td><?= htmlspecialchars($l['autor']) ?></td>
                                    <td><?= htmlspecialchars($l['editorial']) ?></td>
                                    <td><?= htmlspecialchars($l['anio_publicacion']) ?></td>
                                    <td><?= htmlspecialchars($l['genero']) ?></td>
                                    <td><?= htmlspecialchars($l['idioma']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-warning">No hay libros registrados</div>
                <?php endif; ?>
                <a href="?accion=menu" class="btn btn-secondary">Volver al menú</a>

            <?php elseif ($accion === 'crear_form'): ?>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="card-title mb-3">Nuevo Libro</h2>
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">ID Libro</label>
                                <input type="text" name="id_libro" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Título</label>
                                <input type="text" name="titulo" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Autor</label>
                                <input type="text" name="autor" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Editorial</label>
                                <input type="text" name="editorial" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Año Publicación</label>
                                <input type="number" name="anio_publicacion" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Género</label>
                                <input type="text" name="genero" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Idioma</label>
                                <input type="text" name="idioma" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Imagen de Portada</label>
                                <input type="file" name="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                                <small class="text-muted">Formatos permitidos: JPG, PNG, WEBP. Tamaño máximo: 2 MB.</small>
                            </div>
                            <button type="submit" name="crear" class="btn btn-primary">Guardar Libro</button>
                            <a href="?accion=menu" class="btn btn-secondary">Cancelar</a>
                        </form>
                    </div>
                </div>

            <?php elseif ($accion === 'editar_form' && !$libro_editar): ?>
                <h2>Actualizar Libro <i class="fa-solid fa-pen"></i></h2>
                <p>Ingrese el ID del libro a editar</p>
                <form action="" method="GET">
                    <input type="hidden" name="accion" value="editar_form">
                    <div class="mb-3">
                        <label>ID Libro</label>
                        <input type="text" name="id_libro" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-success">Buscar</button>
                </form>
                <br>
                <a href="?accion=menu" class="btn btn-secondary">Volver al menú</a>

            <?php elseif ($libro_editar): ?>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="card-title mb-3">Editar Libro #<?= htmlspecialchars($libro_editar['id_libro']) ?></h2>
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">ID Libro</label>
                                <input type="text" class="form-control" name="id_libro" value="<?= htmlspecialchars($libro_editar['id_libro']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Título</label>
                                <input type="text" class="form-control" name="titulo" value="<?= htmlspecialchars($libro_editar['titulo']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Autor</label>
                                <input type="text" class="form-control" name="autor" value="<?= htmlspecialchars($libro_editar['autor']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Editorial</label>
                                <input type="text" class="form-control" name="editorial" value="<?= htmlspecialchars($libro_editar['editorial']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Año</label>
                                <input type="number" class="form-control" name="anio_publicacion" value="<?= htmlspecialchars($libro_editar['anio_publicacion']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Género</label>
                                <input type="text" class="form-control" name="genero" value="<?= htmlspecialchars($libro_editar['genero']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Idioma</label>
                                <input type="text" class="form-control" name="idioma" value="<?= htmlspecialchars($libro_editar['idioma']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Imagen de Portada Actual</label><br>
                                <?php if (!empty($libro_editar['imagen'])): ?>
                                    <img src="imagen_cargada/<?= htmlspecialchars($libro_editar['imagen']) ?>" alt="Actual" style="width: 70px; height: 95px; object-fit: cover;" class="mb-2 img-thumbnail"><br>
                                <?php endif; ?>
                                <input type="file" name="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                <small class="text-muted">Deje este espacio en blanco si desea conservar la imagen actual.</small>
                            </div>
                            <button type="submit" name="actualizar" class="btn btn-warning">Actualizar Cambios</button>
                            <a href="?accion=menu" class="btn btn-secondary">Cancelar</a>
                        </form>
                    </div>
                </div>

            <?php elseif ($accion === 'eliminar_form'): ?>
                <h2>Eliminar Libro <i class="fa-solid fa-trash-can"></i></h2>
                <p>Ingrese el ID del libro a eliminar</p>
                <form action="" method="POST">
                    <div class="mb-3">
                        <label>ID Libro</label>
                        <input type="text" name="id_libro" class="form-control" required>
                    </div>
                    <button type="submit" name="eliminar" class="btn btn-danger" onclick="return confirm('¿Está seguro de eliminar este registro?')">Eliminar</button>
                </form>
                <br>
                <a href="?accion=menu" class="btn btn-secondary">-Volver al menú</a>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</body>

</html>