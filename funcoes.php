<?php
function limpar($texto) {
    return htmlspecialchars(strip_tags(trim($texto)));
}

function resumo($texto, $limite = 150) {
    if (strlen($texto) <= $limite) return $texto;
    return substr($texto, 0, $limite) . '...';
}

function formatarData($data) {
    $dt = new DateTime($data);
    return $dt->format('d/m/Y \à\s H:i');
}
?>