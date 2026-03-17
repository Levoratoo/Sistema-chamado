<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Active Directory Connection Configuration
    |--------------------------------------------------------------------------
    |
    | Configuração para conexão com o Active Directory da empresa
    |
    */

    'connections' => [
        'default' => [
            // Servidores AD (tentará conectar em ordem)
            'servers' => [
                env('LDAP_SERVER_1', '192.168.1.41'), // VMAD
                env('LDAP_SERVER_2', '192.168.1.50'), // VMADSEC
            ],
            
            // Porta LDAP
            'port' => env('LDAP_PORT', 389),
            
            // Porta LDAPS (SSL)
            'ssl_port' => env('LDAP_SSL_PORT', 636),
            
            // Base DN (onde procurar usuários)
            'base_dn' => env('LDAP_BASE_DN', 'DC=prtbg,DC=local'),
            
            // Usuário de serviço para consultas (opcional)
            'username' => env('LDAP_USERNAME', null),
            'password' => env('LDAP_PASSWORD', null),
            
            // Filtro para buscar usuários ativos
            'user_filter' => env('LDAP_USER_FILTER', 
                '(&(objectClass=user)(objectCategory=person)(!(userAccountControl:1.2.840.113556.1.4.803:=2)))'
            ),
            
            // Timeout de conexão (segundos)
            'timeout' => env('LDAP_TIMEOUT', 5),
            
            // Usar SSL/TLS
            'use_ssl' => env('LDAP_USE_SSL', false),
            'use_tls' => env('LDAP_USE_TLS', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mapeamento de Grupos AD para Roles do Sistema
    |--------------------------------------------------------------------------
    |
    | Mapeia grupos do Active Directory para roles do sistema.
    | A verificação é feita em ordem, o primeiro match define a role.
    |
    */
    'group_role_map' => [
        'Domain Admins' => 'admin',
        'Administradores' => 'admin',
        'Gestores' => 'gestor',
        'Atendentes' => 'atendente',
        'Usuarios' => 'usuario',
        // Adicione mais mapeamentos conforme necessário
    ],

    /*
    |--------------------------------------------------------------------------
    | Configurações de Sincronização
    |--------------------------------------------------------------------------
    */
    'sync' => [
        // Sincronizar automaticamente no login
        'sync_on_login' => env('LDAP_SYNC_ON_LOGIN', true),
        
        // Atualizar dados mesmo se já existirem
        'update_existing' => env('LDAP_UPDATE_EXISTING', true),
        
        // Criar usuários automaticamente no primeiro login
        'create_on_login' => env('LDAP_CREATE_ON_LOGIN', true),
    ],
];






