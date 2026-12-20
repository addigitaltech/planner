<?php
namespace App\Services;

use App\Models\Dependency;
use Illuminate\Support\Collection;

/**
 * Directed dependency graph over nodes keyed "type:id" (category|page|feature).
 * Rules: auto_select / mandatory pull children in (multi-level); recommend only suggests;
 * exclusive flags conflicts. Shared children are keyed once, so they can never be charged twice.
 */
class DependencyEngine
{
    private ?Collection $rules = null;

    private function rules(): Collection
    {
        return $this->rules ??= Dependency::where('is_active', true)->get();
    }

    public function flush(): void { $this->rules = null; }

    public static function key(string $type, int $id): string { return "$type:$id"; }

    /** @param string[] $chosen user-chosen node keys; $excluded = auto_select items the user opted out of */
    public function resolve(array $chosen, array $excluded = []): array
    {
        // Component properties are client-controlled; only accept known key shapes.
        $chosen = array_values(array_unique(array_filter($chosen, fn ($key) =>
            is_string($key) && preg_match('/^(category|page|feature):[1-9][0-9]*$/D', $key) === 1
        )));
        $origin = []; $queue = [];
        foreach ($chosen as $k) { $origin[$k] = 'user'; $queue[] = $k; }
        $recommended = []; $conflicts = [];
        while ($queue) {
            $k = array_shift($queue);
            [$type, $id] = explode(':', $k);
            foreach ($this->rules()->where('parent_type', $type)->where('parent_id', (int) $id) as $r) {
                $child = $r->child_type . ':' . $r->child_id;
                if ($r->rule === 'mandatory' || ($r->rule === 'auto_select' && ! in_array($child, $excluded, true))) {
                    if (! isset($origin[$child])) { $origin[$child] = $r->rule; $queue[] = $child; }
                } elseif ($r->rule === 'recommend') {
                    $recommended[$child] = $r->reason ?: 'Recommended with ' . $k;
                } elseif ($r->rule === 'exclusive') {
                    $conflicts[] = [$k, $child];
                }
            }
        }
        $recommended = array_diff_key($recommended, $origin); // recommendations never cost anything until chosen
        $conflicts = array_values(array_filter($conflicts, fn ($c) => isset($origin[$c[1]])));
        return ['selected' => array_keys($origin), 'origin' => $origin, 'recommended' => $recommended, 'conflicts' => $conflicts];
    }

    /** Selected nodes that mandatorily need $node (so it cannot be removed). */
    public function requiredBy(array $selected, string $node): array
    {
        [$type, $id] = explode(':', $node);
        return $this->rules()->where('rule', 'mandatory')->where('child_type', $type)->where('child_id', (int) $id)
            ->map(fn ($r) => $r->parent_type . ':' . $r->parent_id)
            ->filter(fn ($p) => in_array($p, $selected, true))->values()->all();
    }

    /** What happens to auto-added children if the user removes $node. Returns node => cascade|keep|ask. */
    public function removalImpact(array $chosen, string $node, array $excluded = []): array
    {
        $before = $this->resolve($chosen, $excluded);
        $after = $this->resolve(array_values(array_diff($chosen, [$node])), $excluded);
        $impact = [];
        foreach (array_diff($before['selected'], $after['selected'], [$node]) as $orphan) {
            [$t, $i] = explode(':', $orphan);
            $rule = $this->rules()->first(fn ($r) => $r->child_type === $t && (int) $r->child_id === (int) $i
                && in_array($r->parent_type . ':' . $r->parent_id, [$node, ...$before['selected']], true));
            $impact[$orphan] = $rule?->on_parent_removed ?? 'ask';
        }
        return $impact;
    }

    /** Would adding parent -> child create a loop? (DFS from child looking for parent) */
    public function wouldCreateCycle(string $parent, string $child, ?int $ignoreRuleId = null): bool
    {
        if ($parent === $child) return true;
        $seen = [];
        $walk = function (string $n) use (&$walk, &$seen, $parent, $ignoreRuleId): bool {
            if ($n === $parent) return true;
            if (isset($seen[$n])) return false;
            $seen[$n] = true;
            [$t, $i] = explode(':', $n);
            foreach ($this->rules()->where('parent_type', $t)->where('parent_id', (int) $i) as $r) {
                if ($r->id === $ignoreRuleId || ! in_array($r->rule, ['auto_select', 'mandatory'], true)) continue; // only pulling rules can loop
                if ($walk($r->child_type . ':' . $r->child_id)) return true;
            }
            return false;
        };
        return $walk($child);
    }

    /** Server-side validation of a final configuration. Returns a list of problems. */
    public function validate(array $selected): array
    {
        $problems = [];
        $res = $this->resolve($selected);
        foreach ($res['conflicts'] as [$a, $b]) $problems[] = "$a cannot be combined with $b";
        foreach ($this->rules()->where('rule', 'mandatory') as $r) {
            if (in_array($r->parent_type . ':' . $r->parent_id, $selected, true) && ! in_array($r->child_type . ':' . $r->child_id, $selected, true)) {
                $problems[] = "Missing mandatory item {$r->child_type}:{$r->child_id}";
            }
        }
        return $problems;
    }
}
