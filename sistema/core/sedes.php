<?php
// core/sedes.php

function obtenerSedeUsuario($usuario_id, $pdo) {
    $stmt = $pdo->prepare("SELECT sede FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['sede'] : 'Fusagasugá';
}

function puedeVerSede($usuario_sede, $sede_a_ver) {
    return $usuario_sede === 'Todas' || $usuario_sede === $sede_a_ver;
}

function aplicarFiltroSede($query, $usuario_id, $pdo, $tabla_alias = '') {
    $sede = obtenerSedeUsuario($usuario_id, $pdo);
    
    if ($sede === 'Todas') {
        return $query; // Superadmin ve todo
    }
    
    $alias = $tabla_alias ? $tabla_alias . '.' : '';
    
    if (stripos($query, 'WHERE') !== false) {
        return $query . " AND {$alias}sede = '$sede'";
    } else {
        return $query . " WHERE {$alias}sede = '$sede'";
    }
}
?>