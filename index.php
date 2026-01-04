<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>親子会話ポジティブ分析</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class ="container">
     <header>
       <h1>親子会話ポジティブ分析</h1>
       <p>今日もたくさんポジティブ会話♪</p>  
     </header>

    <main>
      <section class ="input-section">
        <textarea id="input_text" placeholder ="（例）&#10;母：テストどうだった？&#10;子：まあまあかな。&#10;母：まあまあじゃ分からないわよ。"></textarea>
        <button type="button" id="analyze_btn" class="btn-submit">分析を開始する</button>
      </section>

      


      <section id ="result-area" class="result-section">
        <h2>分析結果</h2>
        <div id ="summary_text" class="summary-box"></div>
        
        <div class="dashboard">
        <div class="stat-card">
            <h4>総文字数</h4>
            <span id="stat-word-count">0</span>
        </div>
        <div class="stat-card">
            <h4>ポジネガ比率</h4>
            <div id="ratio-bar-container">
                <div id="ratio-p" style="width: 50%;">ポジ</div>
                <div id="ratio-n" style="width: 50%;">ネガ</div>
            </div>
            <p id="ratio-text">ポジ 0% : ネガ 0%</p>
        </div>
    </div>
          
      <button id="show-label-help" class="btn-help">ラベルの見方・解説</button>

<div id="label-modal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>ラベルの意味一覧</h3>
        <p>PositiveAIは以下の観点で会話を分析しています。</p>
        <div class="modal-body">
            <table class="label-table">
                <thead>
                    <tr><th>コード</th><th>名称</th><th>解説・キーワード</th></tr>
                </thead>
                <tbody id="modal-table-body">
                    </tbody>
            </table>
        </div>
    </div>
</div>
    <div class="label-stats">
        <div class="pos-stats">
            <h5>ポジティブ分類</h5>
            <ul id="pos-list"></ul> </div>
        <div class="neg-stats">
            <h5>ネガティブ分類</h5>
            <ul id="neg-list"></ul> </div>
    </div>

    <div class="phrases-detail">
        <h5>フレーズ別判定履歴</h5>
        <div id="phrases-container"></div> </div>
      </section>

    </main>




</div>

<script src="js/main.js"></script>

</body>
</html>