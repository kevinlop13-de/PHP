<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login_producto.php");
    exit;
}

// Conexión a la base de datos
function conectarBD() {
    $host = "localhost";
    $dbuser = "root";
    $dbpass = "";
    $dbname = "tienda_producto"; // Usar la base de datos creada
    $conn = new mysqli($host, $dbuser, $dbpass, $dbname);
    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    } 
    return $conn;
}

// Procesar el formulario de registro de producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['registrar_producto'])) {
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $cantidad = $_POST['cantidad'];

    // Subir la imagen miniatura
    $imagen_miniatura = "";
    if (isset($_FILES['imagen_miniatura']) && $_FILES['imagen_miniatura']['error'] == 0) {
        $upload_dir = __DIR__ . "/uploads/";  
        $target_file = $upload_dir . basename($_FILES["imagen_miniatura"]["name"]);

        if (move_uploaded_file($_FILES["imagen_miniatura"]["tmp_name"], $target_file)) {
            $imagen_miniatura = "uploads/" . basename($_FILES["imagen_miniatura"]["name"]);
        } else {
            echo "Error al subir la imagen miniatura.";
        }
    }

    // Subir la imagen larga
    $imagen_larga = "";
    if (isset($_FILES['imagen_larga']) && $_FILES['imagen_larga']['error'] == 0) {
        $upload_dir = __DIR__ . "/uploads/";
        $target_file = $upload_dir . basename($_FILES["imagen_larga"]["name"]);

        if (move_uploaded_file($_FILES["imagen_larga"]["tmp_name"], $target_file)) {
            $imagen_larga = "uploads/" . basename($_FILES["imagen_larga"]["name"]);
        } else {
            echo "Error al subir la imagen larga.";
        }
    }

    // Insertar producto en la base de datos
    $conn = conectarBD();
    $sql = "INSERT INTO productos (nombre, descripcion, precio, cantidad, imagen_larga, imagen_miniatura) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiis", $nombre, $descripcion, $precio, $cantidad, $imagen_larga, $imagen_miniatura);
    
    if ($stmt->execute()) {
        echo "Producto registrado exitosamente";
    } else {
        echo "Error al registrar el producto: " . $conn->error;
    }
    $stmt->close();
    $conn->close();
}

// Eliminar producto
if (isset($_GET['eliminar_id'])) {
    $conn = conectarBD();
    $producto_id = $_GET['eliminar_id'];
    $sql = "DELETE FROM productos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $producto_id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    header("Location: registro_producto.php");  // Redirigir para evitar reenvío del formulario
    exit();
}

// Obtener productos registrados
function obtenerProductos() {
    $conn = conectarBD();
    $sql = "SELECT * FROM productos";
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

$productos = obtenerProductos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Producto</title>
    <link rel="stylesheet" href="styles.css"> <!-- Vincula el archivo CSS aquí -->
</head>
<body>
    <h2>Formulario de Registro de Producto</h2>
    <form action="registro_producto.php" method="post" enctype="multipart/form-data">
        <label for="nombre">Nombre del producto</label><br>
        <input type="text" name="nombre" id="nombre" required><br><br>

        <label for="descripcion">Descripción</label><br>
        <textarea name="descripcion" id="descripcion" required></textarea><br><br>

        <label for="precio">Precio</label><br>
        <input type="number" name="precio" id="precio" required><br><br>

        <label for="cantidad">Cantidad</label><br>
        <input type="number" name="cantidad" id="cantidad" required><br><br>

        <label for="imagen_larga">Imagen larga</label><br>
        <input type="file" name="imagen_larga" id="imagen_larga"><br><br>

        <label for="imagen_miniatura">Imagen miniatura</label><br>
        <input type="file" name="imagen_miniatura" id="imagen_miniatura" required><br><br>

        

        <input type="submit" name="registrar_producto" value="Registrar Producto">
    </form>

    <h3>Productos Registrados</h3>
    <?php if ($productos->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Precio</th>
                    <th>Cantidad</th>
                    <th>Miniatura</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while($producto = $productos->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($producto['id']); ?></td>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($producto['descripcion']); ?></td>
                        <td><?php echo htmlspecialchars($producto['precio']); ?></td>
                        <td><?php echo htmlspecialchars($producto['cantidad']); ?></td> 
                        <td><?php if (!empty($producto['imagen_miniatura'])): ?>
                            <img src="<?php echo htmlspecialchars($producto['imagen_miniatura']); ?>" alt="Imagen miniatura" style="width: 50px; height: 50px;">
                            <?php else: ?>
                                <p>No disponible</p>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="editar_producto.php?id=<?php echo $producto['id']; ?>">Editar</a> | 
                            <a href="?eliminar_id=<?php echo $producto['id']; ?>" onclick="return confirm('¿Seguro que deseas eliminar este producto?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No hay productos registrados.</p>
    <?php endif; ?>
</body>
</html>
