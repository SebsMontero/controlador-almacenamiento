<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Group;
use App\Models\File;
use App\Models\Setting;

class AdminController
{
    private User $userModel;
    private Group $groupModel;
    private File $fileModel;
    private Setting $settingModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->groupModel = new Group();
        $this->fileModel = new File();
        $this->settingModel = new Setting();
    }

    // ========== USUARIOS ==========

    public function getUsers(): array
    {
        return $this->userModel->getAll();
    }

    public function createUser(array $data): array
    {
        // Validar datos
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            return [
                'success' => false,
                'message' => 'Todos los campos son requeridos'
            ];
        }

        // Verificar si el email ya existe
        if ($this->userModel->findByEmail($data['email'])) {
            return [
                'success' => false,
                'message' => 'El email ya está registrado'
            ];
        }

        try {
            $userId = $this->userModel->create($data);
            
            return [
                'success' => true,
                'message' => 'Usuario creado exitosamente',
                'user_id' => $userId
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al crear usuario: ' . $e->getMessage()
            ];
        }
    }

    public function updateUser(int $id, array $data): array
    {
        try {
            $success = $this->userModel->update($id, $data);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Usuario actualizado exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'No se realizaron cambios'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al actualizar usuario: ' . $e->getMessage()
            ];
        }
    }

    public function deleteUser(int $id): array
    {
        try {
            // No permitir eliminar al propio usuario admin
            // (se debería verificar con el usuario actual, pero lo simplificamos)
            
            $success = $this->userModel->delete($id);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Usuario eliminado exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al eliminar usuario: ' . $e->getMessage()
            ];
        }
    }

    // ========== GRUPOS ==========

    public function getGroups(): array
    {
        $groups = $this->groupModel->getAll();
        
        // Agregar cantidad de miembros a cada grupo
        foreach ($groups as &$group) {
            $group['members_count'] = $this->groupModel->getMembersCount($group['id']);
        }
        
        return $groups;
    }

    public function createGroup(array $data): array
    {
        if (empty($data['name'])) {
            return [
                'success' => false,
                'message' => 'El nombre del grupo es requerido'
            ];
        }

        try {
            $quotaLimit = isset($data['quota_limit']) && $data['quota_limit'] !== '' 
                ? (int) $data['quota_limit'] 
                : null;

            $groupId = $this->groupModel->create($data['name'], $quotaLimit);
            
            return [
                'success' => true,
                'message' => 'Grupo creado exitosamente',
                'group_id' => $groupId
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al crear grupo: ' . $e->getMessage()
            ];
        }
    }

    public function updateGroup(int $id, array $data): array
    {
        if (empty($data['name'])) {
            return [
                'success' => false,
                'message' => 'El nombre del grupo es requerido'
            ];
        }

        try {
            $quotaLimit = isset($data['quota_limit']) && $data['quota_limit'] !== '' 
                ? (int) $data['quota_limit'] 
                : null;

            $success = $this->groupModel->update($id, $data['name'], $quotaLimit);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Grupo actualizado exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Grupo no encontrado'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al actualizar grupo: ' . $e->getMessage()
            ];
        }
    }

    public function deleteGroup(int $id): array
    {
        try {
            // Verificar si hay usuarios en el grupo
            $membersCount = $this->groupModel->getMembersCount($id);
            
            if ($membersCount > 0) {
                return [
                    'success' => false,
                    'message' => "No se puede eliminar. El grupo tiene {$membersCount} usuario(s) asignado(s)"
                ];
            }

            $success = $this->groupModel->delete($id);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Grupo eliminado exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Grupo no encontrado'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al eliminar grupo: ' . $e->getMessage()
            ];
        }
    }

    // ========== CONFIGURACIÓN ==========

    public function getSettings(): array
    {
        return $this->settingModel->getAll();
    }

    public function updateSetting(string $key, string $value): array
    {
        try {
            $success = $this->settingModel->set($key, $value);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Configuración actualizada exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Error al actualizar configuración'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    public function updateBlockedExtensions(string $extensions): array
    {
        try {
            // Convertir string a array y limpiar
            $extensionsArray = array_map('trim', explode(',', $extensions));
            $extensionsArray = array_filter($extensionsArray); // Eliminar vacíos
            
            $success = $this->settingModel->setBlockedExtensions($extensionsArray);
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Extensiones bloqueadas actualizadas exitosamente'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Error al actualizar extensiones'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    // ========== ESTADÍSTICAS ==========

    public function getDashboardStats(): array
    {
        $stats = $this->fileModel->getStorageStats();
        $totalUsers = count($this->userModel->getAll());
        $totalGroups = count($this->groupModel->getAll());

        return [
            'total_users' => $totalUsers,
            'total_groups' => $totalGroups,
            'total_files' => $stats['total_files'],
            'total_size' => $stats['total_size'],
            'users_with_files' => $stats['users_with_files']
        ];
    }
}