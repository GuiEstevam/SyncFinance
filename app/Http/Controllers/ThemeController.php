<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ThemeController extends Controller
{
    public function getThemeConfig()
    {
        return [
            'feminine' => [
                'light' => [
                    'primary' => '#ec4899',      // Rosa vibrante
                    'secondary' => '#f472b6',    // Rosa claro
                    'accent' => '#a855f7',       // Roxo
                    'background' => '#fdf2f8',   // Rosa muito claro
                    'surface' => '#ffffff',      // Branco
                    'text' => '#831843',         // Rosa escuro
                    'textSecondary' => '#9d174d', // Rosa médio
                    'border' => '#fbcfe8',       // Rosa claro
                    'success' => '#10b981',      // Verde
                    'warning' => '#f59e0b',      // Amarelo
                    'error' => '#ef4444',        // Vermelho
                    'info' => '#3b82f6',         // Azul
                ],
                'dark' => [
                    'primary' => '#f472b6',      // Rosa claro
                    'secondary' => '#ec4899',    // Rosa vibrante
                    'accent' => '#c084fc',       // Roxo claro
                    'background' => '#1f1f23',   // Cinza escuro
                    'surface' => '#2d2d32',      // Cinza médio
                    'text' => '#fce7f3',         // Rosa muito claro
                    'textSecondary' => '#f9a8d4', // Rosa médio
                    'border' => '#4a4a4f',       // Cinza escuro
                    'success' => '#34d399',      // Verde claro
                    'warning' => '#fbbf24',      // Amarelo claro
                    'error' => '#f87171',        // Vermelho claro
                    'info' => '#60a5fa',         // Azul claro
                ]
            ],
            'masculine' => [
                'light' => [
                    'primary' => '#3b82f6',      // Azul vibrante
                    'secondary' => '#60a5fa',    // Azul claro
                    'accent' => '#1e40af',       // Azul escuro
                    'background' => '#eff6ff',   // Azul muito claro
                    'surface' => '#ffffff',      // Branco
                    'text' => '#1e3a8a',         // Azul escuro
                    'textSecondary' => '#1d4ed8', // Azul médio
                    'border' => '#dbeafe',       // Azul claro
                    'success' => '#10b981',      // Verde
                    'warning' => '#f59e0b',      // Amarelo
                    'error' => '#ef4444',        // Vermelho
                    'info' => '#06b6d4',         // Ciano
                ],
                'dark' => [
                    'primary' => '#60a5fa',      // Azul claro
                    'secondary' => '#3b82f6',   // Azul vibrante
                    'accent' => '#93c5fd',      // Azul muito claro
                    'background' => '#0f172a',   // Azul muito escuro
                    'surface' => '#1e293b',      // Azul escuro
                    'text' => '#f1f5f9',         // Azul muito claro
                    'textSecondary' => '#cbd5e1', // Azul médio
                    'border' => '#334155',       // Azul escuro
                    'success' => '#34d399',      // Verde claro
                    'warning' => '#fbbf24',      // Amarelo claro
                    'error' => '#f87171',        // Vermelho claro
                    'info' => '#22d3ee',         // Ciano claro
                ]
            ]
        ];
    }
}
