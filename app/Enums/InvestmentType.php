<?php

namespace App\Enums;

enum InvestmentType: string
{
    case RENDA_FIXA = 'renda_fixa';
    case TESOURO_DIRETO = 'tesouro_direto';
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
            self::RENDA_FIXA, self::TESOURO_DIRETO, self::CDB, self::LCI, self::LCA, self::POUPANCA => 'Renda Fixa',
            self::FUNDO_IMOBILIARIO => 'Fundos Imobiliários',
            self::ACAO, self::ETF, self::BDR => 'Renda Variável',
            self::CRIPTOMOEDA => 'Criptomoedas',
            self::PREVIDENCIA => 'Previdência',
            self::OUTRO => 'Outros',
        };
    }
}
