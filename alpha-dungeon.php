<?php
session_start();

// Initialize or reset game
if (!isset($_SESSION['game']) || isset($_GET['reset'])) {
    $_SESSION['game'] = [
        'player' => [
            'x' => 2,
            'y' => 2,
            'hp' => 20,
            'max_hp' => 20,
            'attack' => 3,
            'gold' => 0,
            'inventory' => []
        ],
        'dungeon' => generateDungeon(60, 30),
        'turn' => 0,
        'message' => 'Welcome to the dungeon. Find EXIT [E]. Arrow keys to move.'
    ];
}

$game = &$_SESSION['game'];
$player = &$game['player'];
$dungeon = &$game['dungeon'];

// Handle actions
if (isset($_GET['move'])) {
    $newX = $player['x'];
    $newY = $player['y'];
    
    switch ($_GET['move']) {
        case 'up': $newY--; break;
        case 'down': $newY++; break;
        case 'left': $newX--; break;
        case 'right': $newX++; break;
    }
    
    // Check if move is valid
    if ($newY >= 0 && $newY < count($dungeon) && $newX >= 0 && $newX < count($dungeon[0])) {
        $tile = $dungeon[$newY][$newX];
        
        if ($tile === '#') {
            $game['message'] = 'You hit a wall.';
        } else {
            $player['x'] = $newX;
            $player['y'] = $newY;
            $game['turn']++;
            
            // Handle tile interactions
            switch ($tile) {
                case 'M':
                    combat();
                    break;
                case 'T':
                    $gold = rand(10, 30);
                    $player['gold'] += $gold;
                    $game['message'] = "Found treasure chest. +" . $gold . " gold.";
                    $dungeon[$newY][$newX] = '.';
                    break;
                case 'H':
                    $heal = rand(5, 10);
                    $player['hp'] = min($player['max_hp'], $player['hp'] + $heal);
                    $game['message'] = "Drank health potion. +" . $heal . " HP.";
                    $dungeon[$newY][$newX] = '.';
                    break;
                case 'S':
                    $player['attack'] += 2;
                    $game['message'] = "Found a sword. Attack +2.";
                    $player['inventory'][] = 'Sword';
                    $dungeon[$newY][$newX] = '.';
                    break;
                case 'E':
                    $game['message'] = "ESCAPED! Gold: " . $player['gold'] . " | Turns: " . $game['turn'];
                    break;
                default:
                    $messages = ['You move forward.', 'Footsteps echo.', 'The dungeon is quiet.', 'Darkness surrounds you.'];
                    $game['message'] = $messages[array_rand($messages)];
            }
        }
    }
    
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

function generateDungeon($width, $height) {
    $dungeon = [];
    
    // Create border walls
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            if ($y === 0 || $y === $height - 1 || $x === 0 || $x === $width - 1) {
                $dungeon[$y][$x] = '#';
            } else {
                $dungeon[$y][$x] = (rand(1, 100) < 72) ? '.' : '#';
            }
        }
    }
    
    // Ensure starting area is clear
    for ($y = 1; $y <= 3; $y++) {
        for ($x = 1; $x <= 3; $x++) {
            $dungeon[$y][$x] = '.';
        }
    }
    
    // Place items
    placeItems($dungeon, 'M', rand(15, 20));
    placeItems($dungeon, 'T', rand(6, 10));
    placeItems($dungeon, 'H', rand(5, 8));
    placeItems($dungeon, 'S', 3);
    
    // Place exit
    $dungeon[$height - 2][$width - 2] = 'E';
    
    return $dungeon;
}

function placeItems(&$dungeon, $item, $count) {
    $placed = 0;
    $attempts = 0;
    while ($placed < $count && $attempts < 2000) {
        $x = rand(4, count($dungeon[0]) - 4);
        $y = rand(4, count($dungeon) - 4);
        
        if ($dungeon[$y][$x] === '.') {
            $dungeon[$y][$x] = $item;
            $placed++;
        }
        $attempts++;
    }
}

function combat() {
    global $game, $player, $dungeon;
    
    $monsterHP = rand(5, 10);
    $monsterAttack = rand(2, 4);
    
    $damage = $player['attack'] + rand(0, 3);
    $monsterHP -= $damage;
    
    if ($monsterHP <= 0) {
        $gold = rand(5, 12);
        $player['gold'] += $gold;
        $game['message'] = "Killed monster. +" . $gold . " gold. [Damage: " . $damage . "]";
        $dungeon[$player['y']][$player['x']] = '.';
    } else {
        $player['hp'] -= $monsterAttack;
        $game['message'] = "Combat! Dealt " . $damage . " damage. Took " . $monsterAttack . " damage.";
        
        if ($player['hp'] <= 0) {
            $player['hp'] = 0;
            $game['message'] = "YOU DIED. Final gold: " . $player['gold'];
        }
    }
}

function renderDungeon() {
    global $player, $dungeon;
    
    $output = '';
    for ($y = 0; $y < count($dungeon); $y++) {
        for ($x = 0; $x < count($dungeon[0]); $x++) {
            if ($player['x'] === $x && $player['y'] === $y) {
                $output .= '<span class="p">@</span>';
            } else {
                $tile = $dungeon[$y][$x];
                $class = match($tile) {
                    '#' => 'w',
                    'M' => 'm',
                    'T' => 't',
                    'H' => 'h',
                    'S' => 's',
                    'E' => 'e',
                    default => 'f'
                };
                $output .= "<span class=\"{$class}\">{$tile}</span>";
            }
        }
        $output .= "\n";
    }
    return $output;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DUNGEON</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #000;
            color: #0f0;
            font-family: 'Courier New', monospace;
            overflow: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            padding: 20px 30px;
            background: linear-gradient(180deg, #001a00 0%, #000 100%);
            border-bottom: 3px solid #0f0;
            box-shadow: 0 2px 10px rgba(0, 255, 0, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 20px;
            font-weight: bold;
        }
        
        .stats {
            display: flex;
            gap: 40px;
        }
        
        .stat {
            display: flex;
            gap: 10px;
            padding: 8px 16px;
            background: rgba(0, 255, 0, 0.05);
            border: 1px solid #0a0;
            border-radius: 4px;
            align-items: center;
        }
        
        .stat-label {
            color: #0a0;
            font-size: 14px;
            letter-spacing: 1px;
        }
        
        .stat-value {
            color: #0f0;
            font-weight: bold;
            font-size: 18px;
            text-shadow: 0 0 5px #0f0;
        }
        
        .hp { color: #f00 !important; text-shadow: 0 0 5px #f00 !important; }
        .gold { color: #ff0 !important; text-shadow: 0 0 5px #ff0 !important; }
        
        .message-bar {
            padding: 15px 30px;
            background: linear-gradient(180deg, #1a1a00 0%, #000 100%);
            border-bottom: 2px solid #0f0;
            border-top: 1px solid #0a0;
            color: #ff0;
            font-size: 16px;
            font-weight: bold;
            text-shadow: 0 0 8px rgba(255, 255, 0, 0.5);
            letter-spacing: 0.5px;
        }
        
        .terminal {
            flex: 1;
            padding: 20px;
            overflow: auto;
            background: radial-gradient(circle at center, #001100 0%, #000 70%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .terminal::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: repeating-linear-gradient(
                0deg,
                rgba(0, 255, 0, 0.03) 0px,
                rgba(0, 255, 0, 0.03) 1px,
                transparent 1px,
                transparent 2px
            );
            pointer-events: none;
        }
        
        pre {
            margin: 0;
            font-size: 16px;
            line-height: 1.2;
            font-weight: bold;
            position: relative;
            z-index: 1;
            filter: drop-shadow(0 0 1px rgba(0, 255, 0, 0.3));
        }
        
        pre span {
            display: inline-block;
            width: 18px;
            text-align: center;
        }
        
        .p { 
            color: #0f0; 
            font-weight: bold;
            font-size: 16px;
            text-shadow: 0 0 10px #0f0, 0 0 15px #0f0, 0 0 20px #0f0;
            animation: blink 1.5s infinite;
        }
        
        @keyframes blink {
            0%, 49% { opacity: 1; transform: scale(1); }
            50%, 100% { opacity: 0.5; transform: scale(0.95); }
        }
        
        .w { color: #666; font-weight: bold; font-size: 16px; text-shadow: 0 0 3px #666; }
        .f { color: #1a1a1a; font-weight: normal; font-size: 16px; }
        .m { color: #ff3333; font-weight: bold; font-size: 16px; text-shadow: 0 0 10px #f00, 0 0 5px #f00; }
        .t { color: #ffdd00; font-weight: bold; font-size: 16px; text-shadow: 0 0 10px #ff0, 0 0 5px #ff0; }
        .h { color: #ff55ff; font-weight: bold; font-size: 16px; text-shadow: 0 0 10px #f0f, 0 0 5px #f0f; }
        .s { color: #00ffff; font-weight: bold; font-size: 16px; text-shadow: 0 0 10px #0ff, 0 0 5px #0ff; }
        .e { color: #00ffff; font-weight: bold; font-size: 16px; text-shadow: 0 0 15px #0ff, 0 0 10px #0ff, 0 0 5px #0ff; animation: pulse 2s infinite; }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
        
        .footer {
            padding: 15px 30px;
            background: linear-gradient(180deg, #000 0%, #001a00 100%);
            border-top: 3px solid #0f0;
            box-shadow: 0 -2px 10px rgba(0, 255, 0, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        
        .controls {
            color: #0f0;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        
        .reset {
            color: #f00;
            cursor: pointer;
            text-decoration: none;
            padding: 6px 12px;
            border: 1px solid #f00;
            border-radius: 3px;
            background: rgba(255, 0, 0, 0.1);
            transition: all 0.3s;
            font-weight: bold;
        }
        
        .reset:hover {
            color: #fff;
            background: #f00;
            box-shadow: 0 0 10px #f00;
        }
        
        .legend {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: #0a0;
            align-items: center;
        }
        
        .legend > div {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .legend span {
            font-weight: bold;
            display: inline-block;
            width: 18px;
            text-align: center;
        }
        
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #000;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #0f0;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #0f0;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="stats">
            <div class="stat">
                <span class="stat-label">HP:</span>
                <span class="stat-value hp"><?= $player['hp'] ?>/<?= $player['max_hp'] ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">ATK:</span>
                <span class="stat-value"><?= $player['attack'] ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">GOLD:</span>
                <span class="stat-value gold"><?= $player['gold'] ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">TURN:</span>
                <span class="stat-value"><?= $game['turn'] ?></span>
            </div>
        </div>
        <div>
            <a href="?reset=1" class="reset">[RESET]</a>
        </div>
    </div>
    
    <div class="message-bar">
        > <?= htmlspecialchars($game['message']) ?>
    </div>
    
    <div class="terminal">
        <pre><?= renderDungeon() ?></pre>
    </div>
    
    <div class="footer">
        <div class="controls">
            CONTROLS: Arrow Keys / WASD
        </div>
        <div class="legend">
            <div><span class="p">@</span>=You</div>
            <div><span class="w">#</span>=Wall</div>
            <div><span class="m">M</span>=Monster</div>
            <div><span class="t">T</span>=Treasure</div>
            <div><span class="h">H</span>=Health</div>
            <div><span class="s">S</span>=Sword</div>
            <div><span class="e">E</span>=Exit</div>
        </div>
    </div>
    
    <script>
        document.addEventListener('keydown', function(e) {
            const key = e.key.toLowerCase();
            let direction = null;
            
            if (key === 'arrowup' || key === 'w') {
                direction = 'up';
            } else if (key === 'arrowdown' || key === 's') {
                direction = 'down';
            } else if (key === 'arrowleft' || key === 'a') {
                direction = 'left';
            } else if (key === 'arrowright' || key === 'd') {
                direction = 'right';
            }
            
            if (direction) {
                e.preventDefault();
                window.location.href = '?move=' + direction;
            }
        });
    </script>
</body>
</html>
