<?php

namespace App\Enums;

enum InvestmentType: string
{
    case RENDA_FIXA = 'renda_fixa';
    case TESOURO_DIRETO = 'tesouro_direto';
    case TESOURO_SELIC = 'tesouro_selic';
    case CDB = 'cdb';
    case LCI = 'lci';
    case LCA = 'lca';
    case FUNDO_IMOBILIARIO = 'fundo_imobiliario';
    case ACAO = 'acao';
    case ETF = 'etf';
    case BDR = 'bdr';
    case CRIPTOMOEDA = 'criptomoeda';
    case PREVIDENCIA = 'previdencia';
    case POUPANCA = 'poupanca';
    case OUTRO = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::RENDA_FIXA => 'Renda Fixa',
            self::TESOURO_DIRETO => 'Tesouro Direto',
            self::TESOURO_SELIC => 'Tesouro Selic',
            self::CDB => 'CDB',
            self::LCI => 'LCI',
            self::LCA => 'LCA',
            self::FUNDO_IMOBILIARIO => 'Fundo Imobiliário',
            self::ACAO => 'Ação',
            self::ETF => 'ETF',
            self::BDR => 'BDR',
            self::CRIPTOMOEDA => 'Criptomoeda',
            self::PREVIDENCIA => 'Previdência',
            self::POUPANCA => 'Poupança',
            self::OUTRO => 'Outro',
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::RENDA_FIXA, self::TESOURO_DIRETO, self::TESOURO_SELIC, self::CDB, self::LCI, self::LCA, self::POUPANCA => 'Renda Fixa',
            self::FUNDO_IMOBILIARIO => 'Fundos Imobiliários',
            self::ACAO, self::ETF, self::BDR => 'Renda Variável',
            self::CRIPTOMOEDA => 'Criptomoedas',
            self::PREVIDENCIA => 'Previdência',
            self::OUTRO => 'Outros',
        };
    }

    /**
     * Whether this type is subject to IR on yields.
     */
    public function isTaxable(): bool
    {
        return match ($this) {
            self::LCI, self::LCA, self::POUPANCA => false,
            default => true,
        };
    }

    /**
     * Whether this type uses manual spreadsheet snapshots instead of auto-yield.
     */
    public function usesSnapshots(): bool
    {
        return $this === self::TESOURO_SELIC;
    }
}

