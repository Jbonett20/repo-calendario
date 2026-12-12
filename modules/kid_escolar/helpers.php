<?php

function kid_escolar_config(): array
{
    $stmt = Database::connection()->prepare('SELECT * FROM kid_escolar_config WHERE id = 1 LIMIT 1');
    $stmt->execute();
    $config = $stmt->fetch();
    if (!$config) {
        throw new RuntimeException('No existe la configuración inicial de Kid Escolar en la base de datos.');
    }

    return $config;
}

function kid_escolar_is_available(?array $config = null): bool
{
    if (!module_is_visible('kid-escolar')) {
        return false;
    }

    if ($config === null) {
        try {
            $config = kid_escolar_config();
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02' && ($error->errorInfo[1] ?? null) !== 1146) {
                throw $error;
            }

            error_log('Kid Escolar no está disponible: falta aplicar la migración de su esquema.');
            return false;
        } catch (RuntimeException $error) {
            error_log('Kid Escolar no está disponible: ' . $error->getMessage());
            return false;
        }
    }

    if (empty($config['fecha_inicio']) || empty($config['fecha_fin'])) {
        return false;
    }

    $today = date('Y-m-d');
    return $config['fecha_inicio'] <= $today && $today <= $config['fecha_fin'];
}
