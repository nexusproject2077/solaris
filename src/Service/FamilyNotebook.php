<?php
namespace App\Service;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class FamilyNotebook
{
    public const KEY = 'solaris_family_v1';
    public const BADGES = ['maze' => 'Fil d’Ariane', 'gods' => 'Expert des dieux', 'animals' => 'Ami des créatures'];

    public function get(SessionInterface $session): array
    {
        return $session->get(self::KEY, ['active' => null, 'profiles' => [], 'plan' => [], 'planSaved' => false]);
    }

    public function save(SessionInterface $session, array $state): void
    {
        $session->set(self::KEY, $state);
    }

    public function snapshot(SessionInterface $session, array $items): array
    {
        $state = $this->get($session);
        $summary = self::summarize($state, $items);
        $result = [];
        foreach ($state['plan'] as $id) {
            if (isset($summary[$id]) && $summary[$id]['status'] !== 'blocked') {
                $result[] = ['title' => $summary[$id]['title'], 'world' => $summary[$id]['world'], 'check' => $summary[$id]['status'] === 'unknown'];
            }
        }
        return $result;
    }

    public static function summarize(array $state, array $items): array
    {
        $result = [];
        $profiles = $state['profiles'];
        foreach ($items as $id => $item) {
            $wanted = [];
            $blocked = [];
            $unknown = [];
            foreach ($profiles as $key => $profile) {
                if (in_array($id, $profile['favorites'], true)) $wanted[] = $profile['name'];
                if (!isset($item['height'], $profile['height'])) $unknown[] = $profile['name'];
                elseif ($profile['height'] < $item['height']) $blocked[] = $profile['name'];
            }
            if (!$wanted) continue;
            $result[$id] = $item + [
                'wanted' => $wanted, 'blocked' => $blocked, 'unknown' => $unknown,
                'common' => count($wanted) === count($profiles),
                'status' => $blocked ? 'blocked' : ($unknown ? 'unknown' : 'ok'),
            ];
        }
        uasort($result, static fn(array $a, array $b) => [$a['status'] === 'blocked', !$a['common']] <=> [$b['status'] === 'blocked', !$b['common']]);
        return $result;
    }
}
