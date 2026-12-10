<?php
namespace App\Support;
use App\Models\{Category, Feature, HostingOption, Page};
class Catalogue
{
    public static function model(?string $type): ?string
    {
        return ['category' => Category::class, 'page' => Page::class, 'feature' => Feature::class, 'hosting' => HostingOption::class][$type] ?? null;
    }
    public static function options(?string $type): array
    {
        $m = self::model($type);
        return $m ? $m::query()->orderBy('name')->pluck('name', 'id')->all() : [];
    }
    public static function label(string $type, int $id): string
    {
        $m = self::model($type);
        return $m ? ($m::withoutGlobalScopes()->find($id)?->name ?? "#$id") : "#$id";
    }
}
