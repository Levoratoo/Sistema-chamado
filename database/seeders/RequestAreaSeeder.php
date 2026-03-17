<?php

namespace Database\Seeders;

use App\Models\RequestArea;
use Illuminate\Database\Seeder;

class RequestAreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            [
                'name' => 'Financeiro',
                'slug' => 'financeiro',
                'description' => 'Reembolsos, adiantamentos, pagamentos e demandas de contabilidade.',
                'icon' => 'currency-dollar',
                'color' => '#10B981',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'name' => 'TI',
                'slug' => 'ti',
                'description' => 'Suporte tecnico, sistemas, acessos, equipamentos e conectividade.',
                'icon' => 'computer-desktop',
                'color' => '#3B82F6',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'name' => 'Compras',
                'slug' => 'compras',
                'description' => 'Compras, cadastro de itens e fornecedores, e solicitacoes de amostra.',
                'icon' => 'shopping-cart',
                'color' => '#F59E0B',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'name' => 'Gente e Gestao',
                'slug' => 'gente-gestao',
                'description' => 'Vagas, movimentacoes, beneficios, ferias, treinamentos e folha.',
                'icon' => 'users',
                'color' => '#8B5CF6',
                'sort_order' => 4,
                'active' => true,
            ],
            [
                'name' => 'Pre Impressao',
                'slug' => 'pre-impressao',
                'description' => 'Gabarito, layout, mockup, prova contratual e impressao.',
                'icon' => 'printer',
                'color' => '#EF4444',
                'sort_order' => 5,
                'active' => true,
            ],
            [
                'name' => 'RR - Registro de Reclamacoes',
                'slug' => 'registro-reclamacoes',
                'description' => 'Abertura de registros de reclamacao RRL, RRI e RRQ.',
                'icon' => 'exclamation-triangle',
                'color' => '#F97316',
                'sort_order' => 6,
                'active' => true,
            ],
            [
                'name' => 'Geral',
                'slug' => 'geral',
                'description' => 'Demandas gerais que nao se encaixam nas areas acima.',
                'icon' => 'document-text',
                'color' => '#6B7280',
                'sort_order' => 7,
                'active' => true,
            ],
        ];

        foreach ($areas as $area) {
            RequestArea::updateOrCreate(
                ['slug' => $area['slug']],
                $area
            );
        }
    }
}
