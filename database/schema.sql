-- Estructura de tablas
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('comprador', 'vendedor', 'administrador') NOT NULL,
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendedor_id INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    imagen VARCHAR(255),
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (vendedor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE facturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comprador_id INT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (comprador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE detalle_factura (
    id INT AUTO_INCREMENT PRIMARY KEY,
    factura_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (factura_id) REFERENCES facturas(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES
('Admin Lab', 'admin@tienda.test', '$2y$10$S.W5W1.h9Z2.X6.G.r8.L.9.9.9.9.9.9.9.9.9.9.9.9.9.9.', 'administrador'),
('Vendedor 1', 'vendedor@tienda.test', '$2y$10$T.X6X2.i0A3.Y7.H.s9.M.0.0.0.0.0.0.0.0.0.0.0.0.0.0.', 'vendedor'),
('Comprador A', 'compradora@tienda.test', '$2y$10$U.Y7Y3.j1B4.Z8.I.t0.N.1.1.1.1.1.1.1.1.1.1.1.1.1.1.', 'comprador'),
('Comprador B', 'compradorb@tienda.test', '$2y$10$V.Z8Z4.k2C5.A9.J.u1.O.2.2.2.2.2.2.2.2.2.2.2.2.2.2.', 'comprador');