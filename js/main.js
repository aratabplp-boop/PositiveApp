$(document).ready(function(){


   // [定数]：analyze.phpのプロンプト定義に厳密に合わせた辞書
   const LABEL_MAP = {
     // ポジティブ
     "p1": "共感",
     "p2": "具体的賞賛",
     "p3": "プロセス褒め",
     "p4": "Iメッセージ",
     "p5": "質問・関心",
     "p6": "存在肯定",
     "p7": "ポジ変換",
     // ネガティブ
     "n1": "指示",
     "n2": "否定",
     "n3": "条件付承認",
     "n4": "比較",
     "n5": "皮肉",
     "n6": "脅し",
     "n7": "無関心"
    };

// [定数]: 解説文を含めた詳細な辞書
    const LABEL_DETAILS = {
        "p1": { name: "共感", desc: "相手の気持ちを受け止める。例：『辛かったね』" },
        "p2": { name: "具体的賞賛", desc: "成果を褒める。例：『90点すごいね！』" },
        "p3": { name: "プロセス褒め", desc: "努力の過程を褒める。例：『毎日勉強してたもんね』" },
        "p4": { name: "Iメッセージ", desc: "自分の気持ちで伝える。例：『私は嬉しいな』" },
        "p5": { name: "質問・関心", desc: "興味を持って問いかける。例：『どう思ったの？』" },
        "p6": { name: "存在肯定", desc: "ありのままを認める。例：『大好きだよ』" },
        "p7": { name: "ポジ変換", desc: "前向きに言い換える。例：『慎重なんだね』" },
        "n1": { name: "指示", desc: "命令する。例：『早くやりなさい』" },
        "n2": { name: "否定", desc: "言葉を遮る・否定する。例：『でも』『違う』" },
        "n3": { name: "条件付承認", desc: "〇〇なら認める。例：『100点なら褒める』" },
        "n4": { name: "比較", desc: "他者と比べる。例：『お兄ちゃんはできたのに』" },
        "n5": { name: "皮肉", desc: "嫌味を言う。例：『へえ、偉いこと』" },
        "n6": { name: "脅し", desc: "恐怖で動かす。例：『やらないとおやつ抜き』" },
        "n7": { name: "無関心", desc: "反応しない・無視する。" }
    };

    // [処理]: テーブルを生成してモーダルに差し込む
    let tableRows = "";
    Object.keys(LABEL_DETAILS).forEach(code => {
        const item = LABEL_DETAILS[code];
        const colorClass = code.startsWith('p') ? 'style="color:#FF8E72; font-weight:bold;"' : 'style="color:#AAB4C1; font-weight:bold;"';
        tableRows += `<tr><td>${code}</td><td ${colorClass}>${item.name}</td><td>${item.desc}</td></tr>`;
    });
    $("#modal-table-body").html(tableRows);

    // [処理]: モーダルを開く
    $("#show-label-help").on("click", function() {
        $("#label-modal").fadeIn(200);
    });

    // [処理]: モーダルを閉じる
    $(".close-modal, #label-modal").on("click", function(e) {
        if (e.target === this) $("#label-modal").fadeOut(200);
    });






    //   処理ボタンがクリックされた時のイベント
 $("#analyze_btn").on("click" , function(){

    // [定数]:入力された値を取得
    const rawText = $("#input_text").val().trim();

    // [処理]:バリデーション（空チェック）
    if (rawText ===""){
        alert("分析する会話を入力してください。");
        return;
    }

    console.log("分析ボタン押下。入力文字数:", rawText.length);

    // [処理]:処理ボタンをローディング状態にする
    $(this).prop("disabled", true).text("Positive-AI分析中...");

    // [情報の送り先]: analyze.phpへデータを飛ばす準備
    // 現時点ではフロントエンドが正しく動いているかログで確認
    console.log("送信データ内容:", rawText);

    // テスト用の表示処理
    $("#result-area").fadeIn(); //ふわっと表示
    $("#summary_text").html("分析エンジン接続準備中...<br>入力された内容は正常に受け取りました。");



  $.ajax({
    url: "analyze.php",
    type: "post",
    data: {text: rawText},
    dataType: "json"
  })
  .done(function(response){
    // PHPから返事が返ってきた後の処理へ


  if(response.status ==="success"){
     const data =response.data //AIが返してくれた中身

    // [処理]：古い表示をリセット
        $("#summary_text").empty(); // 「分析エンジン準備中」を消す
        $("#phrases-container").empty();
        $("#pos-list").empty();
        $("#neg-list").empty();

    // [処理]:Word総数を表示
    $("#stat-word-count").text(rawText.length +"文字");

    // [処理]:ポジティブとネガティブの「延べ数」を数える
    let totalP = 0;
    let totalN = 0;
    const labelCounts ={}; //ラベルごとの回数を記録する箱

    // AIから届いたフレーズのリスト（phrases）を一つずつループで回す
    data.phrases.forEach(function(item){
        item.labels.forEach(l => {
            labelCounts[l]=(labelCounts[l]||0) + 1;
            if(l.startsWith("p")) totalP ++;
            if(l.startsWith("n")) totalN ++;
            
        });


        // [変数]:このフレーズに付いているラベルの数を確認
        // const pCount = item.labels.filter(l => l.startsWith("p")).length;
        // const nCount = item.labels.filter(l => l.startsWith("n")).length;
        // totalP += pCount;
        // totalN += nCount;

        //[処理]: フレーズカードを作って追加していく
        const phraseHtml = `
              <div class = "phrase-card">
                <p class ="p-text">${item.text}</p>
                <div class ="p-labels">

               ${item.labels.map(l => {
               // [変数]：このラベルコード（例：p1）に対応する日本語（例：共感）を辞書から引く
                 const labelName = LABEL_MAP[l] || l;
    
               // [処理]：HTMLを組み立てて返す
              return `<span class="label-badge ${l.startsWith('p') ? 'bg-pos' : 'bg-neg'}">${labelName}</span>`;
              }).join('')}
                </div>
              </div>
        `;
        
        $("#phrases-container").append(phraseHtml);

    });

    //[処理]:分類別の回数リストを表示（P1:１回など）
    Object.keys(labelCounts).forEach(label =>{
        // [変数]：辞書から日本語名を取得。もし辞書にないコードならコード自体を表示（安全策）
        const labelName = LABEL_MAP[label] || label;

    // [処理を表すコード]：リスト項目を作成し、画面の該当リストへ追加    
        const countHtml =`<li>${labelName}: ${labelCounts[label]}回</li>`;
        
        if (label.startsWith("p")){
            $("#pos-list").append(countHtml);
        }else{
            $("#neg-list").append(countHtml);
        }
    }); 




    //[処理]:比率の算出
    const denominator = totalP + totalN;
    const pPercent = denominator > 0 ? Math.round((totalP/denominator)*100) : 0;
    const nPercent = 100 - pPercent;

    // [表示]：比率バーを伸ばしたり縮めたりする
        $('#ratio-p').css('width', pPercent + '%').text('ポジ ' + pPercent + '%');
        $('#ratio-n').css('width', nPercent + '%').text('ネガ ' + nPercent + '%');

        $('#result-area').fadeIn();

       // 不要な「ポジ 0% : ネガ 0%」というテキストを非表示にするか書き換える
        $('#ratio-text').hide(); 

        $('#summary_text').html(data.summary);
        $("#stat-word-count").text(rawText.length + "文字");
        $("#result-area").fadeIn(); 


 }


        })
         .fail(function() {
            alert("通信に失敗しました。");
         })
         .always(function() {
            // 最後に必ずボタンを元に戻す
            $("#analyze_btn").prop("disabled", false).text("分析を開始する");
        });
    });
});