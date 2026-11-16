# Base Inicial del Sistema - Sitio Web Comunitario
**Urbanización José Antonio Anzoátegui**

Este documento establece la arquitectura base, la estructura de directorios bajo el enfoque **Feature-First**, la aplicación de principios **SOLID**, el esquema inicial de la base de datos en **MySQL** y el sistema de diseño visual (colores y componentes UI) orientado a dispositivos móviles (*mobile-first*).

---

## 1. Enfoque Arquitectural: Feature-First & Principios SOLID

Para garantizar un código limpio, mantenible y escalable, el sistema se organiza agrupando los archivos por **características de negocio (features)** en lugar de agruparlos por capas técnicas tradicionales (como controladores, vistas y modelos separados globalmente). Esto reduce el acoplamiento y facilita el trabajo modular.

### Aplicación de Principios SOLID en el Sistema:
*   **S (Single Responsibility Principle - Principio de Responsabilidad Única):** Cada módulo feature (por ejemplo, `censo` o `resena`) maneja exclusivamente su lógica de negocio, interfaz y validación de datos correspondiente.
*   **O (Open/Closed Principle - Principio Abierto/Cerrado):** Las entidades base están diseñadas para permitir la extensión de nuevas funcionalidades (como agregar un módulo de alertas comunitarias) sin modificar el código fuente existente de los módulos actuales.
*   **L (Liskov Substitution Principle - Principio de Sustitución de Liskov):** Los perfiles de usuario (`Administrador`, `VoceroComunal`, `Consultor`) heredan y extienden de una clase/interfaz base de autenticación de forma predecible, manteniendo la integridad de los permisos.
*   **I (Interface Segregation Principle - Principio de Segregación de Interfaces):** Las interfaces de usuario y vistas están fragmentadas según el rol. El `Consultor` (habitante) solo visualiza opciones de lectura y consulta, sin exponer elementos de control administrativo que no le corresponden.
*   **D (Dependency Inversion Principle - Principio de Inversión de Dependencias):** La conexión a la base de datos y los servicios de consultas SQL se abstraen mediante clases de servicio o módulos de conexión centralizados, desacoplando la lógica de la interfaz visual.

---

## 2. Estructura de Directorios (Feature-First)

```text
/
├── assets/
│   ├── css/
│   │   └── main.css              # Estilos globales y variables CSS (Mobile-First)
│   ├── js/
│   │   └── app.js                # Lógica global de navegación y validaciones
│   └── img/                      # Recursos gráficos e iconos
├── config/
│   └── database.php              # Conexión PDO a MySQL (Patrón Singleton)
├── features/
│   ├── auth/                     # Módulo de Autenticación y Control de Roles
│   │   ├── login.php
│   │   ├── logout.php
│   │   └── auth_service.php
│   ├── censo/                    # Módulo M02: Censo Poblacional
│   │   ├── censo_controller.php
│   │   ├── censo_view.php
│   │   └── censo_model.php
│   ├── historia/                 # Módulo M01: Reseña Histórica
│   │   ├── historia_view.php
│   │   └── historia_controller.php
│   ├── infraestructura/          # Módulo M03: Inventario de Infraestructura
│   │   ├── infraestructura_view.php
│   │   └── infraestructura_model.php
│   ├── emprendimientos/          # Módulo M04: Directorio de Comercios
│   │   ├── emprendimientos_view.php
│   │   └── emprendimientos_controller.php
│   └── repositorio/              # Módulo M05: Documentos y Multimedia
│       └── repositorio_view.php
├── index.php                     # Punto de entrada principal (Router básico)
└── README.md
```

---

## 3. Base de Datos Inicial (MySQL)

El esquema relacional normalizado da soporte a los requerimientos técnicos y de seguridad descritos en el proyecto.

```sql
-- Creación de la Base de Datos
CREATE DATABASE IF NOT EXISTS db_comunidad_jaaz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_comunidad_jaaz;

-- 1. Tabla de Usuarios y Roles
CREATE TABLE usuarios (
    idUsuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    cedula VARCHAR(20) UNIQUE NOT NULL,
    correo VARCHAR(100) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    rol ENUM('Administrador', 'VoceroComunal', 'Consultor') DEFAULT 'Consultor',
    fechaRegistro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabla de Censo Poblacional
CREATE TABLE censo (
    idCenso INT AUTO_INCREMENT PRIMARY KEY,
    nombreFamilia VARCHAR(150) NOT NULL,
    cantidadMiembros INT NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    telefonoContacto VARCHAR(20),
    fechaRegistro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabla de Reseña Histórica
CREATE TABLE resena_historica (
    idResena INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    contenido TEXT NOT NULL,
    fechaPublicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Tabla de Infraestructura Comunitaria
CREATE TABLE infraestructura (
    idInfraestructura INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    tipo ENUM('Edificio', 'Tetra', 'Escuela', 'PostaSalud', 'AreaVerde', 'Servicio') NOT NULL,
    ubicacion VARCHAR(255) NOT NULL,
    estado ENUM('Excelente', 'Bueno', 'Deteriorado', 'En Mantenimiento') DEFAULT 'Bueno'
);

-- 5. Tabla de Emprendimientos y Comercios Locales
CREATE TABLE emprendimiento (
    idEmprendimiento INT AUTO_INCREMENT PRIMARY KEY,
    nombreNegocio VARCHAR(150) NOT NULL,
    propietario VARCHAR(100) NOT NULL,
    rubro VARCHAR(100) NOT NULL,
    contacto VARCHAR(50) NOT NULL,
    descripcion TEXT
);

-- 6. Tabla de Documentos Administrativos y Actas
CREATE TABLE documento_administrativo (
    idDocumento INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    tipoDocumento VARCHAR(50) NOT NULL,
    archivoRuta VARCHAR(255) NOT NULL,
    fechaCarga TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. Tabla de Respaldos Automáticos (Backups)
CREATE TABLE respaldo (
    idRespaldo INT AUTO_INCREMENT PRIMARY KEY,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tipoRespaldo VARCHAR(50) DEFAULT 'Manual/Automatico',
    estado ENUM('Exitoso', 'Fallido') DEFAULT 'Exitoso'
);
```

---

## 4. Sistema de Diseño, Colores y Tipografía (Mobile-First)

La paleta de colores y el diseño se han seleccionado para transmitir confianza institucional, arraigo comunitario y máxima legibilidad en dispositivos móviles de gama baja y media (smartphones con pantallas reducidas y conexiones intermitentes).

### 🎨 Paleta de Colores Oficial
*   **Color Primario (Azul Institucional / Confianza):** `#1B3B6F`
    *   *Uso:* Barras de navegación superiores, botones principales de acción y títulos destacados.
*   **Color Secundario (Verde Ecológico / Arraigo y Transformación):** `#2D6A4F`
    *   *Uso:* Indicadores de éxito, elementos gráficos de áreas verdes y botones de confirmación.
*   **Color de Fondo (Neutro Claro / Legibilidad):** `#F8F9FA`
    *   *Uso:* Fondo general de pantallas para reducir la fatiga visual bajo iluminación variable.
*   **Color de Texto Principal (Grafito Oscuro):** `#212529`
    *   *Uso:* Párrafos, etiquetas de formularios y textos informativos.
*   **Color de Acento / Alerta (Coral Cálido):** `#E07A5F`
    *   *Uso:* Notificaciones de advertencia, alertas de respaldo y llamadas secundarias.

### 📐 Pautas de Diseño Mobile-First
1.  **Tipografía responsiva:** Uso de familias sans-serif nativas (`system-ui`, `-apple-system`, `Segoe UI`, `Roboto`) con tamaños base de $16px$ para asegurar lectura cómoda sin necesidad de hacer zoom en celulares.
2.  **Áreas táctiles accesibles:** Botones e interactivos con un tamaño mínimo de altura de $48px$, optimizados para el uso táctil de adultos mayores y jóvenes de la comunidad.
3.  **Optimización de carga:** Estilos CSS puramente nativos y livianos para garantizar apertura instantánea incluso con datos móviles irregulares ($40\%$ de los usuarios reportan intermitencia).