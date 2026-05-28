<?php

function obtenerTodosLosLibros(PDO $pdo): array
{
    $sql = "SELECT id_libro, titulo, autor, editorial, anio_publicacion, genero, idioma, imagen 
            FROM libro 
            ORDER BY titulo ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function obtenerLibroPorId(PDO $pdo, string $id_libro)
{
    $sql = "SELECT id_libro, titulo, autor, editorial, anio_publicacion, genero, idioma, imagen 
            FROM libro 
            WHERE id_libro = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_libro]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


function insertarLibro(
    PDO $pdo,
    string $id_libro,
    string $titulo,
    string $autor,
    string $editorial,
    string $anio_publicacion,
    string $genero,
    string $idioma,
    string $imagen
): bool {
    $sql = "INSERT INTO libro 
            (id_libro, titulo, autor, editorial, anio_publicacion, genero, idioma, imagen) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);

    try {
        return $stmt->execute([
            $id_libro,
            $titulo,
            $autor,
            $editorial,
            $anio_publicacion,
            $genero,
            $idioma,
            $imagen
        ]);
    } catch (PDOException $e) {
        error_log("Error al insertar: " . $e->getMessage());
        return false;
    }
}


function actualizarLibro(
    PDO $pdo,
    string $id_libro,
    string $titulo,
    string $autor,
    string $editorial,
    string $anio_publicacion,
    string $genero,
    string $idioma,
    string $imagen
): bool {
    $sql = "UPDATE libro 
            SET titulo = ?, 
                autor = ?, 
                editorial = ?, 
                anio_publicacion = ?, 
                genero = ?, 
                idioma = ?,
                imagen = ?
            WHERE id_libro = ?";

    $stmt = $pdo->prepare($sql);

    try {
        return $stmt->execute([
            $titulo,
            $autor,
            $editorial,
            $anio_publicacion,
            $genero,
            $idioma,
            $imagen,
            $id_libro
        ]);
    } catch (PDOException $e) {
        error_log("Error al actualizar: " . $e->getMessage());
        return false;
    }
}


function eliminarLibro(PDO $pdo, string $id_libro): bool
{
    $sql = "DELETE FROM libro WHERE id_libro = ?";
    $stmt = $pdo->prepare($sql);

    try {
        return $stmt->execute([$id_libro]);
    } catch (PDOException $e) {
        error_log("Error al eliminar: " . $e->getMessage());
        return false;
    }
}
