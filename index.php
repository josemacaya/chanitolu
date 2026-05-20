<?php
// 1. INICIALIZACIÓN DE SESIÓN Y SEGURIDAD BÁSICA
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Configuración de la Regla de Negocio Mayorista
const ENVIO_GRATIS_MINIMO = 250000;
const MONEDA = 'CLP';

// 2. BACKEND: SIMULACIÓN DE 40 PRODUCTOS
$paises_multinacionales = [
    'Brasil' => 'br', 'Argentina' => 'ar', 'EE.UU.' => 'us', 
    'Suiza' => 'ch', 'Polonia' => 'pl', 'Alemania' => 'de', 
    'Bélgica' => 'be', 'España' => 'es', 'China' => 'cn', 
    'Italia' => 'it', 'Sri Lanka' => 'lk', 'India' => 'in', 
    'Francia' => 'fr', 'Japón' => 'jp'
];

$iconos_productos = ['🍬', '🍡', '🍪', '🍭', '🍫', '🥨', '🍯', '🍩', '🍿'];
$productos = [];

for ($i = 1; $i <= 40; $i++) {
    $pais_nombre = array_rand($paises_multinacionales);
    $codigo_bandera = $paises_multinacionales[$pais_nombre];
    $precio = rand(15000, 85000); 
    $oferta = (rand(1, 10) > 8); 

    $productos[$i] = [
        'nombre' => 'Caja Variedades ' . $pais_nombre . ' Mod.' . $i . ' (Por Mayor)',
        'origen' => $pais_nombre,
        'codigo_bandera' => $codigo_bandera,
        'precio_mayor' => $precio,
        'oferta' => $oferta,
        'precio_antes' => $oferta ? ($precio + rand(5000, 15000)) : $precio,
        'icono' => $iconos_productos[array_rand($iconos_productos)],
        'stock' => rand(10, 200)
    ];
}

// 3. LÓGICA DEL CARRITO DE COMPRAS CON NOTIFICACIONES DINÁMICAS
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

if (isset($_GET['accion']) && $_GET['accion'] == 'agregar') {
    $id = intval($_GET['id']);
    $cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 1;
    
    if (isset($productos[$id]) && $cantidad > 0) {
        if (isset($_SESSION['carrito'][$id])) {
            $_SESSION['carrito'][$id] += $cantidad;
        } else {
            $_SESSION['carrito'][$id] = $cantidad;
        }
        // Mensaje dinámico para el Toast
        $_SESSION['toast_msg'] = "✅ " . $cantidad . "x " . $productos[$id]['nombre'] . " agregado al pedido.";
    }
    header('Location: index.php');
    exit;
}

if (isset($_GET['accion']) && $_GET['accion'] == 'vaciar') {
    $_SESSION['carrito'] = [];
    $_SESSION['toast_msg'] = "🗑️ Carrito vaciado correctamente.";
    header('Location: index.php');
    exit;
}

// 4. CÁLCULO DE TOTALES
$subtotal = 0;
$total_items = 0;
foreach ($_SESSION['carrito'] as $id => $cant) {
    if (isset($productos[$id])) {
        $subtotal += $productos[$id]['precio_mayor'] * $cant;
        $total_items += $cant;
    }
}

$falta_envio_gratis = ENVIO_GRATIS_MINIMO - $subtotal;
$envio_gratis = ($falta_envio_gratis <= 0);

// Capturar el mensaje Toast y limpiarlo
$toast_message = '';
if (isset($_SESSION['toast_msg'])) {
    $toast_message = $_SESSION['toast_msg'];
    unset($_SESSION['toast_msg']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHANITOLU Wholesale | Importaciones Multinacionales</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        :root {
            --primary: #ffaa00; 
            --secondary: #00ffaa; 
            --text-light: #ffffff;
            --text-gray: #d1d5db;
            --glass-bg: rgba(15, 20, 30, 0.70);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Inter', sans-serif; 
            color: var(--text-light); 
            line-height: 1.6; 
            display: flex; 
            height: 100vh; 
            overflow: hidden; 
            position: relative;
            background-color: #050a14;
        }

        /* FONDO DINÁMICO DE CONFITERÍA CON ANIMACIÓN KEN BURNS */
        .bg-dynamic {
            position: absolute;
            top: -5%; left: -5%;
            width: 110%; height: 110%;
            background-image: linear-gradient(rgba(5, 10, 20, 0.75), rgba(5, 10, 20, 0.85)), url('https://images.unsplash.com/photo-1574226516831-e1dff420e507?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            z-index: -1;
            animation: kenBurns 30s infinite alternate ease-in-out;
        }
        @keyframes kenBurns {
            0% { transform: scale(1) translate(0, 0); }
            100% { transform: scale(1.08) translate(-1%, -1%); }
        }

        /* BARRA DE OFERTAS DINÁMICA (MARQUEE) */
        .ticker-wrap {
            width: 100%; background-color: var(--primary); color: #000;
            padding: 5px 0; overflow: hidden; position: absolute; top: 0; left: 0; z-index: 1000;
            font-weight: 800; font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase;
        }
        .ticker { display: inline-block; white-space: nowrap; padding-left: 100%; animation: ticker 25s linear infinite; }
        .ticker-item { padding: 0 2rem; display: inline-block; }
        @keyframes ticker { 0% { transform: translate3d(0, 0, 0); } 100% { transform: translate3d(-100%, 0, 0); } }

        /* SIDEBAR */
        .sidebar { width: 280px; background: rgba(10, 15, 25, 0.85); border-right: 1px solid var(--glass-border); padding: 50px 30px 30px; display: flex; flex-direction: column; backdrop-filter: blur(15px); z-index: 100; }
        .logo { font-size: 2.2rem; font-weight: 800; color: #fff; letter-spacing: -1px; margin-bottom: 40px; text-shadow: 0 0 15px rgba(255, 170, 0, 0.5); }
        .logo span { color: var(--primary); }
        .search-bar { background: rgba(0,0,0,0.5); border: 1px solid var(--glass-border); border-radius: 8px; padding: 10px; display: flex; align-items: center; gap: 10px; margin-bottom: 30px; transition: 0.3s; }
        .search-bar:focus-within { border-color: var(--primary); box-shadow: 0 0 10px rgba(255, 170, 0, 0.3); }
        .search-bar input { background: transparent; border: none; color: #fff; flex: 1; outline: none; }
        .search-bar i { color: var(--text-gray); }
        .nav-links { list-style: none; flex: 1; }
        .nav-links li { margin-bottom: 10px; }
        .nav-links a { color: var(--text-gray); text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 15px; padding: 12px; border-radius: 8px; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .nav-links a:hover, .nav-links a.active { background-color: rgba(255, 170, 0, 0.15); color: var(--primary); font-weight: 600; transform: translateX(5px); }
        .user-panel { border-top: 1px solid var(--glass-border); padding-top: 20px; font-size: 0.9rem; color: var(--text-gray); display: flex; align-items: center; justify-content: space-between; }

        /* MAIN CONTENT AREA */
        .main-content { flex: 1; overflow-y: auto; padding: 60px 30px 30px; position: relative; scroll-behavior: smooth; }
        .main-content::-webkit-scrollbar { width: 8px; }
        .main-content::-webkit-scrollbar-track { background: rgba(0,0,0,0.3); }
        .main-content::-webkit-scrollbar-thumb { background: rgba(255,170,0,0.5); border-radius: 10px; }

        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 15px; border-bottom: 1px solid var(--glass-border); }
        header h1 { font-size: 2.5rem; font-weight: 800; text-shadow: 0 4px 10px rgba(0,0,0,0.8); background: linear-gradient(90deg, #fff, #ffaa00); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .location { font-size: 0.95rem; color: #fff; display: flex; align-items: center; gap: 8px; background: rgba(0,0,0,0.5); padding: 8px 15px; border-radius: 20px; border: 1px solid var(--primary); backdrop-filter: blur(5px); box-shadow: 0 0 15px rgba(255,170,0,0.2); }
        .location i { color: var(--primary); }

        /* TARJETAS GLASSMORPHISM CON ANIMACIÓN DE ENTRADA */
        .glass-card { background-color: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 16px; padding: 25px; backdrop-filter: blur(12px); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4); transition: all 0.3s ease; }
        .glass-card:hover { border-color: var(--primary); transform: translateY(-8px) scale(1.02); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6), 0 0 20px rgba(255, 170, 0, 0.3); z-index: 10; }

        /* GRID DE PRODUCTOS */
        .layout { display: grid; grid-template-columns: 2.5fr 1fr; gap: 30px; }
        @media (max-width: 1000px) { .layout { grid-template-columns: 1fr; } }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
        
        .product-card { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.6s forwards; }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

        .product-img-placeholder { height: 160px; background-color: rgba(0, 0, 0, 0.4); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 4.5rem; margin-bottom: 15px; border: 1px dashed rgba(255,255,255,0.2); transition: transform 0.3s ease; }
        .product-card:hover .product-img-placeholder { transform: scale(1.05); border-color: var(--primary); }
        
        .tag-oferta { position: absolute; top: 15px; left: 15px; background-color: #ef4444; color: white; padding: 5px 10px; font-size: 0.75rem; font-weight: 800; border-radius: 6px; box-shadow: 0 0 15px rgba(239, 68, 68, 0.8); z-index: 10; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
        
        .tag-origen { font-size: 0.9rem; color: var(--primary); font-weight: 800; display: flex; align-items: center; gap: 10px; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; }
        .flag-img { width: 28px; border-radius: 3px; box-shadow: 0 2px 5px rgba(0,0,0,0.6); }
        
        .products-grid h3 { font-size: 1.1rem; margin-bottom: 10px; height: 50px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5); transition: color 0.3s; }
        .product-card:hover h3 { color: var(--primary); }

        .price-box { margin-bottom: 15px; border-top: 1px solid var(--glass-border); padding-top: 10px; display: flex; align-items: baseline; gap: 10px; }
        .price-wholesale { font-size: 1.7rem; font-weight: 900; color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5); }
        .price-before { text-decoration: line-through; color: var(--text-gray); font-size: 0.95rem; }
        
        .form-add { display: flex; gap: 10px; }
        .form-add input { width: 65px; background: rgba(0,0,0,0.6); border: 1px solid var(--glass-border); border-radius: 8px; color: #fff; text-align: center; font-weight: bold; font-size: 1.1rem; outline: none; transition: border 0.3s; }
        .form-add input:focus { border-color: var(--primary); }
        .btn-add { background: var(--primary); color: #000; font-weight: 800; border: none; padding: 12px; border-radius: 8px; flex: 1; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); font-size: 0.9rem; text-transform: uppercase; }
        .btn-add:hover { background: #ffd700; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255, 170, 0, 0.5); }

        /* CARRITO LATERAL DINÁMICO */
        .cart-panel { background-color: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 16px; padding: 25px; height: fit-content; position: sticky; top: 30px; backdrop-filter: blur(15px); box-shadow: 0 10px 40px rgba(0,0,0,0.6); }
        .cart-title { font-size: 1.5rem; font-weight: 800; border-bottom: 1px solid var(--glass-border); padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; }
        
        .shipping-alert { background: rgba(0, 0, 0, 0.6); padding: 15px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 20px; border-left: 5px solid var(--secondary); color: #fff; box-shadow: inset 0 0 10px rgba(0,255,170,0.1); }
        .shipping-alert.success { border-left-color: #4ade80; background: rgba(74, 222, 128, 0.15); animation: pulse 2s infinite; }
        .shipping-alert strong { color: var(--secondary); }
        .progress-bar-container { background: rgba(0,0,0,0.8); height: 12px; border-radius: 6px; margin-top: 10px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        .progress-bar { background: linear-gradient(90deg, var(--secondary), #4ade80, var(--secondary)); background-size: 200% 200%; height: 100%; transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1); animation: gradientFlow 3s ease infinite; }
        @keyframes gradientFlow { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        
        .cart-items { max-height: 350px; overflow-y: auto; margin-bottom: 20px; padding-right: 10px; }
        .cart-items::-webkit-scrollbar { width: 5px; }
        .cart-items::-webkit-scrollbar-track { background: rgba(0,0,0,0.2); border-radius: 10px; }
        .cart-items::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 10px; }

        .cart-item { display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; padding: 15px 0; border-bottom: 1px dashed rgba(255,255,255,0.2); animation: fadeInRight 0.3s ease-out; }
        @keyframes fadeInRight { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
        
        .cart-item div { flex: 1; display: flex; flex-direction: column; gap: 4px; }
        .cart-item strong { color: #fff; font-size: 1rem; }
        
        .cart-total { display: flex; justify-content: space-between; align-items: center; font-size: 1.8rem; font-weight: 900; margin-top: 15px; padding-top: 20px; border-top: 2px solid var(--glass-border); color: #fff; }
        .btn-checkout { display: flex; justify-content: center; align-items: center; gap: 10px; width: 100%; text-align: center; background: linear-gradient(90deg, var(--secondary), #4ade80); color: #000; font-weight: 900; padding: 16px; border-radius: 10px; text-decoration: none; margin-top: 25px; transition: all 0.3s; text-transform: uppercase; letter-spacing: 1px; box-shadow: 0 4px 15px rgba(0, 255, 170, 0.4); }
        .btn-checkout:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0, 255, 170, 0.6); }
        .btn-vaciar { display: block; text-align: center; color: #ef4444; font-size: 0.85rem; margin-top: 15px; text-decoration: none; font-weight: 600; transition: 0.2s; }
        .btn-vaciar:hover { color: #ff6b6b; text-decoration: underline; }

        footer { margin-top: 80px; text-align: center; font-size: 0.85rem; color: var(--text-gray); padding: 30px 0; border-top: 1px solid var(--glass-border); background-color: rgba(0,0,0,0.85); backdrop-filter: blur(10px); margin-left: -30px; margin-right: -30px; }

        /* TOAST NOTIFICATION (Mensaje Dinámico Flotante) */
        .toast {
            position: fixed; bottom: 30px; right: 30px; background: rgba(10, 15, 25, 0.95);
            border: 1px solid var(--secondary); border-left: 5px solid var(--secondary);
            color: #fff; padding: 15px 25px; border-radius: 8px; font-weight: 600;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5), 0 0 20px rgba(0,255,170,0.2);
            z-index: 9999; transform: translateX(120%); transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            backdrop-filter: blur(10px);
        }
        .toast.show { transform: translateX(0); }

    </style>
</head>
<body>

<div class="bg-dynamic"></div>
<div class="ticker-wrap">
    <div class="ticker">
        <div class="ticker-item">🔥 Oferta Mayorista: 20% Dcto en Chocolates Suizos 🔥</div>
        <div class="ticker-item">🚢 Nuevo embarque de Gomitas Japonesas en Bodega Central 🚢</div>
        <div class="ticker-item">🚚 Envío Gratis a todo el país por compras sobre $250.000 🚚</div>
        <div class="ticker-item">⭐ Proveedor Oficial: CHANITOLU Wholesale ⭐</div>
    </div>
</div>

<nav class="sidebar">
    <div class="logo">CHANI<span>TOLU</span></div>
    
    <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Filtrar catálogo...">
    </div>

    <ul class="nav-links">
        <li><a href="#" class="active"><i class="fas fa-box"></i> Catálogo B2B</a></li>
        <li><a href="#"><i class="fas fa-bolt"></i> Flash Sales</a></li>
        <li><a href="#"><i class="fas fa-dolly"></i> Mis Embarques</a></li>
        <li><a href="#"><i class="fas fa-chart-pie"></i> Estadísticas</a></li>
        <li><a href="#"><i class="fas fa-globe-americas"></i> Orígenes</a></li>
        <li><a href="#"><i class="fas fa-cogs"></i> Ajustes</a></li>
    </ul>
    <div class="user-panel">
        <div>
            <i class="fas fa-user-circle" style="font-size: 1.3rem; color: var(--primary);"></i>
            <span style="font-weight: 600; margin-left: 5px;">José Macaya</span>
        </div>
    </div>
</nav>

<main class="main-content">
    <header>
        <div>
            <h1>Trading Dashboard B2B</h1>
        </div>
        <div class="location">
            <i class="fas fa-map-marker-alt"></i>
            <span>Viña del Mar, Chile</span>
        </div>
    </header>

    <div class="layout">
        <div>
            <h2 style="margin-bottom: 25px; font-size: 1.8rem; text-shadow: 0 2px 5px rgba(0,0,0,0.8); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-layer-group" style="color: var(--primary);"></i> Importaciones Disponibles
            </h2>
            <div class="products-grid" id="productsGrid">
                <?php 
                $delay = 0;
                foreach ($productos as $id => $prod): 
                ?>
                    <div class="product-card glass-card" data-nombre="<?php echo strtolower($prod['nombre']); ?>" data-origen="<?php echo strtolower($prod['origen']); ?>" style="animation-delay: <?php echo $delay; ?>s;">
                        <?php if ($prod['oferta']): ?>
                            <span class="tag-oferta"><i class="fas fa-tag"></i> OFERTA</span>
                        <?php endif; ?>
                        
                        <div class="product-img-placeholder">
                            <?php echo $prod['icono']; ?>
                        </div>
                        
                        <span class="tag-origen">
                            <img src="https://flagcdn.com/w40/<?php echo $prod['codigo_bandera']; ?>.png" class="flag-img" alt="<?php echo $prod['origen']; ?>"> 
                            <?php echo $prod['origen']; ?>
                        </span>
                        
                        <h3><?php echo $prod['nombre']; ?></h3>
                        
                        <div class="price-box">
                            <span class="price-wholesale">$<?php echo number_format($prod['precio_mayor'], 0, ',', '.'); ?></span>
                            <?php if ($prod['oferta']): ?>
                                <span class="price-before">$<?php echo number_format($prod['precio_antes'], 0, ',', '.'); ?></span>
                            <?php endif; ?>
                        </div>

                        <form action="index.php?accion=agregar&id=<?php echo $id; ?>" method="POST" class="form-add">
                            <input type="number" name="cantidad" value="1" min="1">
                            <button type="submit" class="btn-add"><i class="fas fa-cart-arrow-down"></i> Añadir</button>
                        </form>
                    </div>
                <?php 
                $delay += 0.05; 
                endforeach; 
                ?>
            </div>
        </div>

        <aside>
            <div class="cart-panel glass-card">
                <div class="cart-title">
                    <span>Orden de Compra</span>
                    <i class="fas fa-truck-loading" style="color: var(--secondary);"></i>
                </div>

                <?php if ($subtotal > 0): ?>
                    <?php if ($envio_gratis): ?>
                        <div class="shipping-alert success">
                            <i class="fas fa-check-circle"></i> ¡Volumen alcanzado! <strong>Despacho Gratis</strong> autorizado.
                        </div>
                    <?php else: ?>
                        <div class="shipping-alert">
                            Agrega <strong>$<?php echo number_format($falta_envio_gratis, 0, ',', '.'); ?></strong> más al palet para liberar el <strong>Despacho Gratis</strong>.
                            <?php 
                            $porcentaje = ($subtotal / ENVIO_GRATIS_MINIMO) * 100; 
                            ?>
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%;"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="cart-items">
                    <?php if (empty($_SESSION['carrito'])): ?>
                        <div style="text-align: center; padding: 40px 0; color: var(--text-gray);">
                            <i class="fas fa-box-open" style="font-size: 3rem; opacity: 0.5; margin-bottom: 10px;"></i>
                            <p>El palet está vacío.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($_SESSION['carrito'] as $id => $cant): ?>
                            <?php if (isset($productos[$id])): ?>
                                <div class="cart-item">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <strong style="color: var(--primary);"><?php echo $cant; ?>x</strong> 
                                            <img src="https://flagcdn.com/w20/<?php echo $productos[$id]['codigo_bandera']; ?>.png" style="width:16px; border-radius:2px;" alt="flag"> 
                                            <span style="color:#fff; font-weight:600; font-size: 0.95rem;"><?php echo $productos[$id]['nombre']; ?></span>
                                        </div>
                                        <small style="color:var(--text-gray); margin-left: 28px;">SKU: CT-<?php echo str_pad($id, 4, '0', STR_PAD_LEFT); ?></small>
                                    </div>
                                    <span style="font-weight:900; color:#fff;">$<?php echo number_format($productos[$id]['precio_mayor'] * $cant, 0, ',', '.'); ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="cart-total">
                    <span>Total Neto:</span>
                    <span style="color: var(--primary);">$<?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                </div>

                <?php if (!empty($_SESSION['carrito'])): ?>
                    <a href="#" class="btn-checkout" onclick="alert('Generando Factura Proforma y orden de despacho...');">
                        <i class="fas fa-file-signature"></i> Procesar Orden
                    </a>
                    <a href="index.php?accion=vaciar" class="btn-vaciar"><i class="fas fa-times-circle"></i> Limpiar Palet</a>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <footer>
        <p>&copy; 2026 CHANITOLU Variedades Wholesale.</p>
        <p style="font-size: 0.8rem; margin-top: 5px;">Conexión Global Mayorista B2B/B2C</p>
    </footer>
</main>

<div id="toast" class="toast"><?php echo $toast_message; ?></div>

<script>
    // Filtrado de Búsqueda
    document.getElementById('searchInput').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        const productCards = document.querySelectorAll('.product-card');

        productCards.forEach(card => {
            const nombre = card.getAttribute('data-nombre');
            const origen = card.getAttribute('data-origen');
            if (nombre.includes(searchTerm) || origen.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    });

    // Lógica para mostrar el Toast si hay mensaje
    window.addEventListener('DOMContentLoaded', (event) => {
        const toast = document.getElementById('toast');
        if (toast.innerText.trim() !== '') {
            setTimeout(() => { toast.classList.add('show'); }, 100);
            setTimeout(() => { toast.classList.remove('show'); }, 3500);
        }
    });
</script>

</body>
</html>