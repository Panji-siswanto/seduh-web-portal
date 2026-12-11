<?php

namespace App\Enums;

enum BannerPlacement: string
{
    case Hero = 'hero';
    case PromoStrip = 'promo_strip';
    case CatalogueTop = 'catalogue_top';
}