<?php
session_start();
class Card {
    private string $color;
    private string $shape;
    private bool $isFaceUp;
    private bool $isCollected;
    private int $position;

    public function __construct(string $color, string $shape, int $position) {
        $this->color = $color;
        $this->shape = $shape;
        $this->position = $position;
        $this->isFaceUp = false;
        $this->isCollected = false;
    }

    public function getColor(): string {
        return $this->color;
    }

    public function getShape(): string {
        return $this->shape;
    }

    public function getPosition(): int {
        return $this->position;
    }

    public function isFaceUp(): bool {

        return $this->isFaceUp;

    }

    public function isCollected(): bool {
        return $this->isCollected;
    }

    public function flip(): void {
        if (!$this->isCollected) {

            $this->isFaceUp = !$this->isFaceUp;

        }
    }

    public function collect(): void {
        $this->isCollected = true;
        $this->isFaceUp = false;
    }

    public function reset(): void {
        $this->isFaceUp = false;
    }

    public function getDescription(): string {
        return $this->color . ' ' . $this->shape;
    }

}

class Player {
    private string $name;
    private array $collectedCards;
    private float $memoryProbability;
    public function __construct(string $name, float $memoryProbability = 0.7) {
        $this->name = $name;
        $this->collectedCards = [];
        $this->memoryProbability = max(0, min(1, $memoryProbability));
    }

    public function getName(): string {
        return $this->name;
    }

    public function getMemoryProbability(): float {
        return $this->memoryProbability;
    }

    public function addCollectedCard(Card $card): void {
        $this->collectedCards[] = $card;
    }

    public function getCollectedCards(): array {
        return $this->collectedCards;
    }

    public function getScore(): int {
        return count($this->collectedCards);
    }

    public function remembersCard(): bool {
        return mt_rand() / mt_getrandmax() <= $this->memoryProbability;
    }

}

class GameBoard {
    private array $cards;
    private const COLORS = ['Red', 'Blue', 'Green', 'Yellow'];
    private const SHAPES = ['Square', 'Circle', 'Triangle', 'Oval'];
    private const TOTAL_PAIRS = 16;

    public function __construct() {
        $this->cards = [];
        $this->initializeCards();
        $this->shuffleCards();
    }

    private function initializeCards(): void {
        $position = 0;

        for ($i = 0; $i < self::TOTAL_PAIRS; $i++) {
            $color = self::COLORS[$i % count(self::COLORS)];
            $shape = self::SHAPES[floor($i / count(self::COLORS)) % count(self::SHAPES)];
            $this->cards[] = new Card($color, $shape, $position++);
            $this->cards[] = new Card($color, $shape, $position++);
        }
    }

    private function shuffleCards(): void {
        shuffle($this->cards);

        foreach ($this->cards as $index => $card) {
            $reflection = new ReflectionClass($card);
            $property = $reflection->getProperty('position');
            $property->setAccessible(true);
            $property->setValue($card, $index);
        }
    }

    public function getCards(): array {
        return $this->cards;
    }

    public function getCardAt(int $position): ?Card {
        return $this->cards[$position] ?? null;
    }

    public function getAvailablePositions(): array {
        $positions = [];

        foreach ($this->cards as $card) {
            if (!$card->isCollected()) {
                $positions[] = $card->getPosition();
            }
        }

        return $positions;
    }

    public function isGameOver(): bool {
        foreach ($this->cards as $card) {
            if (!$card->isCollected()) {
                return false;
            }
        }

        return true;
    }

    public function toArray(): array {
        return array_map(function($card) {
            return [
                'color' => $card->getColor(),
                'shape' => $card->getShape(),
                'pos' => $card->getPosition(),
                'face' => $card->isFaceUp(),
                'collected' => $card->isCollected(),
                'desc' => $card->getDescription()
            ];
        }, $this->cards);

    }

}

class Game {
    private GameBoard $board;
    private array $players;
    private int $currentPlayerIndex;
    private array $memory;
    public function __construct(Player $player1, Player $player2) {
        $this->board = new GameBoard();
        $this->players = [$player1, $player2];
        $this->currentPlayerIndex = 0;
        $this->memory = [
            $player1->getName() => [],
            $player2->getName() => []
        ];
    }

    public function getBoard(): GameBoard {
        return $this->board;
    }

    private function getCurrentPlayer(): Player {
        return $this->players[$this->currentPlayerIndex];
    }

    private function switchPlayer(): void {
        $this->currentPlayerIndex = ($this->currentPlayerIndex + 1) % count($this->players);
    }

    private function chooseCard(Player $player, array $availablePositions): int {
        $playerName = $player->getName();
        $playerMemory = $this->memory[$playerName];
        if (!empty($playerMemory) && $player->remembersCard()) {
            foreach ($playerMemory as $position => $cardInfo) {
                foreach ($playerMemory as $otherPosition => $otherCardInfo) {
                    if ($position != $otherPosition && 
                        $cardInfo['color'] === $otherCardInfo['color'] && 
                        $cardInfo['shape'] === $otherCardInfo['shape']) {
                        return $position;
                    }
                }
            }

            if (!empty($playerMemory)) {
                return array_rand($playerMemory);
            }
        }

        return $availablePositions[array_rand($availablePositions)];
    }

    public function playTurn(): string {
        $log = "";
        $currentPlayer = $this->getCurrentPlayer();
        $availablePositions = $this->getBoard()->getAvailablePositions();

        if (count($availablePositions) < 2) {
            return $log;
        }

        $log .= "=== {$currentPlayer->getName()}\n";

        $firstChoice = $this->chooseCard($currentPlayer, $availablePositions);

        $firstCard = $this->getBoard()->getCardAt($firstChoice);

        $firstCard->flip();

        $log .= "First choice: Position {$firstChoice} - {$firstCard->getDescription()}\n";

        $remainingPositions = array_filter($availablePositions, fn($pos) => $pos != $firstChoice);

        $secondChoice = $this->chooseCard($currentPlayer, array_values($remainingPositions));

        $secondCard = $this->getBoard()->getCardAt($secondChoice);

        $secondCard->flip();

        $log .= "Second choice: Position {$secondChoice} - {$secondCard->getDescription()}\n";

        if ($firstCard->getColor() === $secondCard->getColor() && 
            $firstCard->getShape() === $secondCard->getShape()) {
            $log .= "* MATCH! {$currentPlayer->getName()} collects the pair! *\n";
            $firstCard->collect();
            $secondCard->collect();
            $currentPlayer->addCollectedCard($firstCard);
            $currentPlayer->addCollectedCard($secondCard);
            unset($this->memory[$currentPlayer->getName()][$firstChoice]);
            unset($this->memory[$currentPlayer->getName()][$secondChoice]);
        } else {
            $log .= "No match. Cards turned face down.\n";
            $this->memory[$currentPlayer->getName()][$firstChoice] = [
                'color' => $firstCard->getColor(),
                'shape' => $firstCard->getShape()
            ];

            $this->memory[$currentPlayer->getName()][$secondChoice] = [
                'color' => $secondCard->getColor(),
                'shape' => $secondCard->getShape()
            ];

            $firstCard->reset();
            $secondCard->reset();
            $this->switchPlayer();
        }

        return $log;
    }

    public function playGame(int $safetyLimit = 200): string {
        $log = "=== MEMORY CARD GAME START ===\n\n";
        $turn = 1;

        while (!$this->getBoard()->isGameOver()) {
            $log .= "Turn #{$turn}\n";
            $log .= $this->playTurn();
            $turn++;
            if ($turn > $safetyLimit) {
                $log .= "Game terminated after {$safetyLimit} turns for safety.\n";
                break;
            }
        }

        $log .= "\n=== GAME OVER ===\n\n";

        $player1 = $this->players[0];

        $player2 = $this->players[1];

        $log .= "Final Scores:\n";

        $log .= "{$player1->getName()}: {$player1->getScore()} cards\n";

        $log .= "{$player2->getName()}: {$player2->getScore()} cards\n\n";

        if ($player1->getScore() > $player2->getScore()) {
            $log .= "* WINNER: {$player1->getName()} *\n";
        } elseif ($player2->getScore() > $player1->getScore()) {
            $log .= "* WINNER: {$player2->getName()} *\n";
        } else {
            $log .= "* IT'S A TIE! *\n";
        }

        $log .= "\nCollected Cards:\n";

        foreach ($this->players as $player) {
            $log .= "{$player->getName()}: ";
            $cards = array_map(fn($card) => $card->getDescription(), $player->getCollectedCards());
            $log .= implode(', ', $cards) . "\n";
        }

        return $log;
    }

}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'run') {
    $p1prob = isset($_POST['p1']) ? floatval($_POST['p1']) : 0.8;
    $p2prob = isset($_POST['p2']) ? floatval($_POST['p2']) : 0.6;
    $player1 = new Player('Player A', $p1prob);
    $player2 = new Player('Player B', $p2prob);

    $game = new Game($player1, $player2);

    $result = $game->playGame();

    header('Content-Type: application/json');

    echo json_encode(['success' => true, 'result' => $result]);

    exit;
}

?>

<!doctype html>

<html lang="id">

<head>

  <meta charset="utf-8">

  <meta name="viewport" content="width=device-width,initial-scale=1">

  <title>Memory Card Game - Simulation</title>

  <style>

    :root{--bg:#0f172a;--card:#e2e8f0;--accent:#1a0c0c;--muted:#94a3b8}

    body{font-family:Inter,system-ui,Segoe UI,Roboto,Helvetica,Arial; background:linear-gradient(180deg,#7a0d0d 0%,#0b1220 100%);color:var(--card);margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px}

    .container{width:100%;max-width:980px;background:linear-gradient(180deg,rgba(255,255,255,0.02),rgba(255,255,255,0.01));border:1px solid rgba(255,255,255,0.04);padding:24px;border-radius:12px;box-shadow:0 8px 30px rgba(2,6,23,0.7)}

    h1{margin:0 0 8px;font-size:20px}

    p.lead{color:var(--muted);margin:0 0 18px}

    .controls{display:flex;gap:8px;align-items:center;margin-bottom:18px}

    input[type=number]{width:80px;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:var(--card)}

    button{background:var(--accent);border:none;padding:10px 14px;border-radius:10px;color:#f7f7f7;cursor:pointer;font-weight:600}

    button.secondary{background:transparent;color:var(--card);border:1px solid rgba(255,255,255,0.04)}



 

    .board{display:grid;grid-template-columns:repeat(8,1fr);gap:10px;margin-bottom:18px}

    .card{height:64px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;letter-spacing:0.6px}

    .card.hidden{background:linear-gradient(180deg,#0b1220,#09101a);border:1px dashed rgba(255,255,255,0.03);color:var(--muted)}

    .card.faceup{background:#fff9;border:2px solid rgba(255,255,255,0.08);color:#071021}

    .card.collected{background:rgba(255,255,255,0.04);color:var(--muted);text-decoration:line-through}



    pre.log{background:#170101;padding:12px;border-radius:8px;color:#cfeefb;overflow:auto;max-height:320px}

    footer{margin-top:12px;color:var(--muted);font-size:13px}



    @media (max-width:700px){.board{grid-template-columns:repeat(4,1fr)} }

  </style>

</head>

<body>

  <div class="container">

    <h1>Memory Card Game — PHP OOP Simulation</h1>

    <p class="lead">Tekan <strong>Run Simulation</strong> untuk menjalankan permainan otomatis (dua pemain) menggunakan kelas OOP PHP yang Anda berikan.</p>



    <div class="controls">

      <label>P1 memory: <input id="p1" type="number" min="0" max="1" step="0.05" value="0.8"></label>

      <label>P2 memory: <input id="p2" type="number" min="0" max="1" step="0.05" value="0.6"></label>

      <button id="run">Run Simulation</button>

      <button id="reset" class="secondary">Clear</button>

      <div style="flex:1"></div>

    </div>



    <h2 style="margin:8px 0">Game Log</h2>

    <pre id="log" class="log">Tekan "Run Simulation" untuk melihat hasil...</pre>

  </div>



  <script>

    const runBtn = document.getElementById('run');

    const logEl = document.getElementById('log');

    const p1El = document.getElementById('p1');

    const p2El = document.getElementById('p2');

    const resetBtn = document.getElementById('reset');



    runBtn.addEventListener('click', async () => {

      runBtn.disabled = true;

      runBtn.textContent = 'Running...';

      logEl.textContent = 'Menjalankan simulasi...';



      const data = new URLSearchParams();

      data.append('action','run');

      data.append('p1', p1El.value);

      data.append('p2', p2El.value);



      try {

        const res = await fetch(window.location.href, { method: 'POST', body: data });

        const json = await res.json();

        if (json.success) {

          logEl.textContent = json.result;

        } else {

          logEl.textContent = 'Terjadi kesalahan saat menjalankan game.';

        }

      } catch (err) {

        logEl.textContent = 'Error: ' + err.message;

      }



      runBtn.disabled = false;

      runBtn.textContent = 'Run Simulation';

    });



    resetBtn.addEventListener('click', () => {

      logEl.textContent = '';

    });

  </script>

</body>

</html>

