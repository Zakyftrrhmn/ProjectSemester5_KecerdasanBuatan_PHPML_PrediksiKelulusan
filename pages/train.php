<?php

declare(strict_types=1);

use Phpml\Dataset\CsvDataset;
use Phpml\Dataset\ArrayDataset;
use Phpml\Classification\NaiveBayes;
use Phpml\Classification\KNearestNeighbors;
use Phpml\CrossValidation\StratifiedRandomSplit;
use Phpml\Metric\Accuracy;
use Phpml\Metric\ConfusionMatrix;
use Phpml\ModelManager;

require __DIR__ . '/../vendor/autoload.php';

function ensureDirs(): void
{
    foreach (['storage', 'storage/uploads', 'storage/models'] as $dir) {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . $dir;
        if (!is_dir($path)) @mkdir($path, 0777, true);
    }
}
ensureDirs();

$errors = [];
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi upload
    if (!isset($_FILES['dataset']) || $_FILES['dataset']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload CSV gagal. Pastikan file dipilih.';
    } else {
        $tmp = $_FILES['dataset']['tmp_name'];
        $name = 'dataset.csv';
        $dest = dirname(__DIR__) . '/storage/uploads/' . $name;

        // Pindahkan file
        if (!move_uploaded_file($tmp, $dest)) {
            $errors[] = 'Gagal menyimpan file upload.';
        } else {
            // Hitung jumlah fitur (kolom - 1 untuk label)
            if (($fh = fopen($dest, 'r')) !== false) {
                $header = fgetcsv($fh);
                fclose($fh);
                if (!$header || count($header) < 2) {
                    $errors[] = 'Format CSV tidak valid. Minimal 2 kolom (fitur + label).';
                } else {
                    $featureCount = count($header) - 1;

                    // Muat dataset dari CSV (baris pertama sebagai header = true)
                    // CsvDataset: kolom terakhir = label. (docs)
                    $dataset = new CsvDataset($dest, $featureCount, true);

                    $samples = $dataset->getSamples();
                    $labels = $dataset->getTargets();

                    if (count($samples) < 10) {
                        $errors[] = 'Data terlalu sedikit. Minimal 10 baris agar pembagian train/test masuk akal.';
                    } else {
                        // Stratified split agar proporsi kelas seimbang di train & test (docs)
                        $testSize = isset($_POST['test_size']) ? max(0.1, min(0.4, (float)$_POST['test_size'])) : 0.2;
                        $split = new StratifiedRandomSplit(new ArrayDataset($samples, $labels), $testSize, 1234);

                        $trainSamples = $split->getTrainSamples();
                        $trainLabels = $split->getTrainLabels();
                        $testSamples = $split->getTestSamples();
                        $testLabels = $split->getTestLabels();

                        // Pilih algoritma
                        $algo = $_POST['algo'] ?? 'nb';
                        if ($algo === 'knn') {
                            $k = isset($_POST['k']) ? max(1, (int)$_POST['k']) : 3;
                            $classifier = new KNearestNeighbors($k);
                        } else {
                            $classifier = new NaiveBayes(); // default, simpel & tanpa dep eksternal
                        }

                        // Latih
                        $classifier->train($trainSamples, $trainLabels);

                        // Evaluasi
                        $predicted = [];
                        foreach ($testSamples as $s) {
                            $predicted[] = $classifier->predict($s);
                        }
                        $accuracy = Accuracy::score($testLabels, $predicted);
                        $cmatrix = ConfusionMatrix::compute($testLabels, $predicted);

                        // Simpan model ke file (persistency via ModelManager)
                        $modelPath = dirname(__DIR__) . '/storage/models/model.phpml';
                        $manager = new ModelManager();
                        $manager->saveToFile($classifier, $modelPath);

                        $result = [
                            'featureCount' => $featureCount,
                            'rows' => count($samples),
                            'testSize' => $testSize,
                            'algo' => ($algo === 'knn') ? "KNN (k=" . ($k ?? 3) . ")" : "Naive Bayes",
                            'accuracy' => $accuracy,
                            'cmatrix' => $cmatrix,
                            'modelPath' => $modelPath,
                            'csvHeader' => $header,
                        ];
                    }
                }
            } else {
                $errors[] = 'Tidak bisa membaca CSV.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Latih Model — Prediksi Kelulusan PNP</title>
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
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-4xl w-full p-8 md:p-12 border border-gray-100 animate-fadeIn">
        <div class="flex items-center justify-between mb-8">
            <a class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-300 flex items-center gap-2" href="../index.php">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11.293 4.707L4.586 11.414a1 1 0 000 1.414l6.707 6.707a1 1 0 001.414-1.414L7.414 13H19a1 1 0 100-2H7.414l5.293-5.293a1 1 0 00-1.414-1.414z" />
                </svg>
                Kembali
            </a>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-800">
                Latih Model
            </h2>
        </div>

        <p class="text-gray-500 mb-8 md:text-lg">
            Unggah dataset Anda, pilih algoritma, lalu latih model untuk memulai prediksi.
        </p>

        <?php if ($errors) : ?>
            <div class="bg-red-50 border border-red-200 text-red-700 p-6 rounded-xl mb-8">
                <div class="flex items-center mb-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <strong class="text-lg">Terjadi kesalahan:</strong>
                </div>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="space-y-8">
            <div class="bg-gray-50 p-6 rounded-2xl border border-gray-100">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="dataset" class="block text-sm font-semibold text-gray-700 mb-2">File Dataset (CSV)</label>
                        <input id="dataset" type="file" name="dataset" accept=".csv" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700 border border-gray-300 rounded-full cursor-pointer transition-colors duration-300">
                        <p class="mt-2 text-xs text-gray-500">Pastikan kolom label, seperti `status_lulus`, berada di <strong>paling kanan</strong>.</p>
                    </div>
                    <div>
                        <label for="algo" class="block text-sm font-semibold text-gray-700 mb-2">Algoritma</label>
                        <select id="algo" name="algo" class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                            <option value="nb">Naive Bayes (Disarankan)</option>
                            <option value="knn">K-Nearest Neighbors</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div>
                        <label for="test_size" class="block text-sm font-semibold text-gray-700 mb-2">Ukuran Test Split (0.1–0.4)</label>
                        <input id="test_size" type="number" name="test_size" min="0.1" max="0.4" step="0.05" value="0.2" class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                    </div>
                    <div>
                        <label for="k" class="block text-sm font-semibold text-gray-700 mb-2">K untuk KNN (Jika KNN dipilih)</label>
                        <input id="k" type="number" name="k" min="1" step="1" value="3" class="mt-1 block w-full rounded-full border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                    </div>
                </div>
            </div>

            <div>
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-6 rounded-full shadow-lg transition-all duration-300 transform hover:scale-105" type="submit">
                    Latih & Simpan Model
                </button>
            </div>
        </form>

        <?php if ($result) : ?>
            <div class="mt-12">
                <div class="bg-green-50 border border-green-200 text-green-700 p-6 rounded-2xl mb-8">
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-green-500 mr-3" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.532-1.59-1.59a.75.75 0 10-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l4.5-6.3z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            <p class="font-bold text-xl">Model berhasil dilatih & disimpan!</p>
                            <p class="text-sm mt-1 break-all">
                                Lokasi: <code><?= htmlspecialchars($result['modelPath']) ?></code>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 p-8 rounded-2xl border border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">Ringkasan Pelatihan</h3>
                    <ul class="space-y-3 text-gray-700">
                        <li class="flex justify-between items-center pb-2 border-b border-gray-200">
                            <span class="font-semibold">Jumlah Data</span>
                            <span class="text-gray-900"><?= (int)$result['rows'] ?> baris</span>
                        </li>
                        <li class="flex justify-between items-center pb-2 border-b border-gray-200">
                            <span class="font-semibold">Jumlah Fitur</span>
                            <span class="text-gray-900"><?= (int)$result['featureCount'] ?> kolom</span>
                        </li>
                        <li class="flex justify-between items-center pb-2 border-b border-gray-200">
                            <span class="font-semibold">Algoritma</span>
                            <span class="text-gray-900"><?= htmlspecialchars($result['algo']) ?></span>
                        </li>
                        <li class="flex justify-between items-center pb-2 border-b border-gray-200">
                            <span class="font-semibold">Akurasi Model</span>
                            <span class="text-green-600 font-bold text-lg"><?= number_format($result['accuracy'] * 100, 2) ?>%</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-8 bg-gray-50 p-8 rounded-2xl border border-gray-100">
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Confusion Matrix</h3>
                    <p class="text-sm text-gray-500 mb-4">Menunjukkan seberapa akurat model memprediksi setiap kelas.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-center border-collapse">
                            <thead class="bg-gray-100">
                                <tr class="border-b border-gray-200">
                                    <th class="py-3 px-4 text-gray-700 font-semibold text-sm rounded-tl-xl"></th>
                                    <th class="py-3 px-4 text-gray-700 font-semibold text-sm">Predicted 0</th>
                                    <th class="py-3 px-4 text-gray-700 font-semibold text-sm rounded-tr-xl">Predicted 1</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-white">
                                    <td class="py-3 px-4 border border-gray-200 text-gray-800 font-semibold">Actual 0</td>
                                    <?php if (isset($result['cmatrix'][0])) : ?>
                                        <?php foreach ($result['cmatrix'][0] as $cell) : ?>
                                            <td class="py-3 px-4 border border-gray-200 text-gray-800"><?= (int)$cell ?></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tr>
                                <tr class="bg-white">
                                    <td class="py-3 px-4 border border-gray-200 text-gray-800 font-semibold">Actual 1</td>
                                    <?php if (isset($result['cmatrix'][1])) : ?>
                                        <?php foreach ($result['cmatrix'][1] as $cell) : ?>
                                            <td class="py-3 px-4 border border-gray-200 text-gray-800"><?= (int)$cell ?></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p class="mt-8 text-center">
                    <a class="inline-flex items-center gap-2 bg-gray-800 hover:bg-gray-900 text-white font-bold py-4 px-8 rounded-full shadow-lg transition-all duration-300 transform hover:-translate-y-1" href="predict.php">
                        Lanjut ke Halaman Prediksi
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.707 19.293l6.707-6.707a1 1 0 000-1.414l-6.707-6.707a1 1 0 00-1.414 1.414L16.586 11H5a1 1 0 100 2h11.586l-5.293 5.293a1 1 0 001.414 1.414z" />
                        </svg>
                    </a>
                </p>

                <details class="mt-8 p-6 bg-gray-50 rounded-2xl border border-gray-200">
                    <summary class="font-semibold text-gray-700 cursor-pointer text-lg">Butuh contoh dataset CSV?</summary>
                    <pre class="mt-4 text-xs text-gray-600 bg-white p-4 rounded-lg border border-gray-200 overflow-x-auto whitespace-pre-wrap leading-relaxed"><?= htmlspecialchars(
                                                                                                                                                                    'ipk,sks_lulus,semester,kehadiran_persen,remedial,magang_selesai,ta_proposal_lulus,status_lulus
3.45,110,7,92,0,1,1,1
3.10,98,6,88,1,0,0,0
3.75,120,8,95,0,1,1,1
2.80,80,6,70,1,0,0,0
3.20,100,7,85,0,1,1,1
2.95,90,6,78,1,1,0,0
3.60,118,8,90,0,1,1,1
3.00,95,7,82,1,0,0,0
3.25,105,7,89,0,1,1,1
2.70,78,5,68,1,0,0,0'
                                                                                                                                                                ) ?></pre>
                </details>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>