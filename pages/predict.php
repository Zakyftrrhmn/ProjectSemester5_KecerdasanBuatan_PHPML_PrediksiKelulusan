<?php

declare(strict_types=1);

use Phpml\ModelManager;

require __DIR__ . '/../vendor/autoload.php';

$modelPath = dirname(__DIR__) . '/storage/models/model.phpml';
$model = null;
$hasil = null;
$errors = [];

// Load model yang sudah dilatih
if (file_exists($modelPath)) {
    $manager = new ModelManager();
    $model = $manager->restoreFromFile($modelPath);
} else {
    $errors[] = "Model belum tersedia. Silakan latih dulu di halaman Latih Model.";
}

// Prediksi ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $model) {
    $ipk              = (float)($_POST['ipk'] ?? 0);
    $sks_lulus        = (int)($_POST['sks_lulus'] ?? 0);
    $semester         = (int)($_POST['semester'] ?? 0);
    $kehadiran        = (float)($_POST['kehadiran_persen'] ?? 0);
    $remedial         = (int)($_POST['remedial'] ?? 0);
    $magang_selesai   = (int)($_POST['magang_selesai'] ?? 0);
    $ta_proposal      = (int)($_POST['ta_proposal_lulus'] ?? 0);

    $sample = [$ipk, $sks_lulus, $semester, $kehadiran, $remedial, $magang_selesai, $ta_proposal];

    try {
        $pred = $model->predict($sample);
        $hasil = ($pred == 1) ? "✅ Diprediksi LULUS" : "❌ Diprediksi BELUM LULUS";
    } catch (Throwable $e) {
        $errors[] = "Terjadi kesalahan saat prediksi: " . $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Prediksi Kelulusan Mahasiswa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.8s ease-out forwards;
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen flex items-center justify-center p-6 md:p-12">
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-2xl w-full p-8 md:p-12 border border-gray-100 animate-fadeIn">
        <div class="flex items-center justify-between mb-8">
            <a class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-300 flex items-center gap-2" href="../index.php">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11.293 4.707L4.586 11.414a1 1 0 000 1.414l6.707 6.707a1 1 0 001.414-1.414L7.414 13H19a1 1 0 100-2H7.414l5.293-5.293a1 1 0 00-1.414-1.414z" />
                </svg>
                Kembali
            </a>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-800">
                Prediksi Kelulusan
            </h2>
        </div>

        <p class="text-gray-500 mb-8 md:text-lg">
            Isi data mahasiswa yang ingin Anda prediksi. Pastikan semua data akurat agar hasil prediksi optimal.
        </p>

        <?php if ($errors): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 p-6 rounded-xl mb-8">
                <div class="flex items-center mb-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <strong class="text-lg">⚠ Terjadi kesalahan:</strong>
                </div>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="ipk" class="block text-sm font-semibold text-gray-700 mb-2">IPK</label>
                    <input type="number" name="ipk" id="ipk" step="0.01" min="0" max="4" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                </div>
                <div>
                    <label for="sks_lulus" class="block text-sm font-semibold text-gray-700 mb-2">SKS Lulus</label>
                    <input type="number" name="sks_lulus" id="sks_lulus" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="semester" class="block text-sm font-semibold text-gray-700 mb-2">Semester</label>
                    <input type="number" name="semester" id="semester" min="1" max="8" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                </div>
                <div>
                    <label for="kehadiran_persen" class="block text-sm font-semibold text-gray-700 mb-2">Kehadiran (%)</label>
                    <input type="number" name="kehadiran_persen" id="kehadiran_persen" min="0" max="100" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="remedial" class="block text-sm font-semibold text-gray-700 mb-2">Remedial</label>
                    <select name="remedial" id="remedial" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                        <option value="0">Tidak (0)</option>
                        <option value="1">Ya (1)</option>
                    </select>
                </div>
                <div>
                    <label for="magang_selesai" class="block text-sm font-semibold text-gray-700 mb-2">Magang Selesai</label>
                    <select name="magang_selesai" id="magang_selesai" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                        <option value="0">Belum (0)</option>
                        <option value="1">Sudah (1)</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="ta_proposal_lulus" class="block text-sm font-semibold text-gray-700 mb-2">Proposal TA Lulus</label>
                <select name="ta_proposal_lulus" id="ta_proposal_lulus" required class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                    <option value="0">Belum (0)</option>
                    <option value="1">Sudah (1)</option>
                </select>
            </div>

            <button class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-6 rounded-full shadow-lg transition-all duration-300 transform hover:scale-105" type="submit">
                Prediksi Kelulusan
            </button>
        </form>

        <?php if ($hasil): ?>
            <div class="mt-12 p-8 rounded-2xl text-center font-bold text-3xl md:text-4xl shadow-xl
                <?= ($hasil[0] === '✅') ? 'bg-green-100 text-green-800 border-4 border-green-300' : 'bg-red-100 text-red-800 border-4 border-red-300' ?>">
                <?= htmlspecialchars($hasil) ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>