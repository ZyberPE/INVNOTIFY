<?php

namespace InventoryNotifier;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerItemPickupEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\player\Player;
use pocketmine\item\Item;

class Main extends PluginBase implements Listener {

    public function onEnable(): void {
        $this->saveDefaultConfig();
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    /**
     * Handle inventory full when picking up items.
     */
    public function onPickup(PlayerItemPickupEvent $event): void {
        $player = $event->getPlayer();
        $item = $event->getItem()->getItem();

        if (!$player->getInventory()->canAddItem($item)) {
            $event->cancel();
            $player->sendMessage($this->getConfig()->get("messages")["pickup-full"]);
        }
    }

    /**
     * Handle player death and inventory full for killer.
     */
    public function onDeath(PlayerDeathEvent $event): void {
        $player = $event->getPlayer();
        $killer = $player->getLastDamageCause()?->getDamager();

        if ($killer instanceof Player) {
            $drops = $event->getDrops();
            $event->setDrops([]); // We'll handle manually

            foreach ($drops as $drop) {
                if ($killer->getInventory()->canAddItem($drop)) {
                    $killer->getInventory()->addItem($drop);
                } else {
                    $player->getWorld()->dropItem($player->getPosition(), $drop);
                    $killer->sendMessage($this->getConfig()->get("messages")["kill-full"]);
                    $player->sendMessage($this->getConfig()->get("messages")["death-drop"]);
                }
            }
        }
    }

    /**
     * Handle mined items and inventory full.
     */
    public function onBlockBreak(BlockBreakEvent $event): void {
        $player = $event->getPlayer();

        // Only check for survival mode
        if ($player->isCreative()) return;

        $drops = $event->getDrops();
        $addedAll = true;

        foreach ($drops as $drop) {
            if ($player->getInventory()->canAddItem($drop)) {
                $player->getInventory()->addItem($drop);
            } else {
                $addedAll = false;
                $player->getWorld()->dropItem($player->getPosition(), $drop);
            }
        }

        if (!$addedAll) {
            $player->sendMessage($this->getConfig()->get("messages")["mining-full"]);
        }

        $event->cancel(); // Prevent default drop (we manually handled inventory)
    }
}
