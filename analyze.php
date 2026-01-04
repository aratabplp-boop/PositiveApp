<?php

// [処理]: 隠れているエラーをすべて画面にさらけ出す
ini_set('display_errors', 1);
error_reporting(E_ALL);

// [物語：入力された会話をAIに届け、返ってきた詳細な判定をDBの2つのテーブルに刻む]

require_once "db_init.php"; //扉を開ける鍵（$pdo）

// [情報の受け取り]:JSの$.ajaxから送られてくるデータ
$input_text = isset($_POST["text"])?$_POST["text"]:"";

if(!$input_text){
    echo json_encode(["status" => "error", "message" => "テキストが空です"]);
    exit;
}

// ---1.Gemini APIへのリクエスト準備---
$apiKey = GEMINI_API_KEY;
$apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $apiKey;

// [処理]：AIに「フレーズ分解」と「複数ラベル判定」を厳格に依頼する命令書
$prompt = "あなたは親子の会話分析官、兼対話コーチです。以下の会話を親の発言フレーズ単位で分解し、各フレーズに該当するラベルを全て付与してJSONで返してください。
ポジティブ：p1(共感),p2(具体的賞賛),p3(プロセス褒め),p4(Iメッセージ),p5(質問・関心),p6(存在肯定),p7(ポジ変換)
ネガティブ：n1(指示),n2(否定),n3(条件付承認),n4(比較),n5(皮肉),n6(脅し),n7(無関心)

【出力ルール】
1. summaryは以下の3点を、親の想いに寄り添ったコーチング視点で記述してください。
   ・親への共感はMust。温かみのあるコメントで全体を構成
   ・結末を重視。会話の最後にこどもがどのような気持ちになっているか。子どもがポジティブであることを最大限評価。ネガティブなまま終わっているのであればどうすればよかったかの具体的なアドバイスを。
   ・構成についてもコーチング。すべてポジティブなまま展開すればベスト。ポジティブ→ネガティブ→ポジティブといったサンドイッチ型もGood.
2. summary内では 'p1' や 'n2' といった【分類コードは一切使用せず】、必ず '共感' や '否定' といった【日本語の名称のみ】を使って記述してください。   
3. summary内にHTMLタグ（<br>など）を含めても構いません。
4. 全体で200文字程度に収めてください。


JSONフォーマット：
{
  \"summary\": \"全体のアドバイス\",
  \"phrases\": [
    {\"text\": \"フレーズ内容\", \"labels\": [\"p1\", \"p3\"]}
  ]
}会話内容：
" . $input_text;

// [処理]：cURLを使ってGoogleのサーバーにデータを送ります
$ch = curl_init($apiUrl);
$payload = json_encode([
    "contents"=>[["parts" =>[["text" => $prompt]]]]
]);

curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// [処理]: SSL証明書の検証を一時的にスキップする（診断のため）
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
// [調査用]：Googleから実際に届いた生のデータをログに残す
file_put_contents('debug_api.log', $response);
curl_close($ch);

// [情報の和訳]：AIの返答（JSON文字列）を、PHPで扱える「連想配列」に変換
$result = json_decode($response, true);

// Geminiのレスポンス構造からテキスト部分を抽出してパース
$ai_json_text = $result["candidates"][0]["content"]["parts"][0]["text"];

// マークダウンの```json...```を除去して純粋なJSONにする
$ai_json_text = preg_replace('/^```json\s+|```$/', '', $ai_json_text);
$analysis = json_decode($ai_json_text, true);


// --- 2. データベースへの保存（親子リレーション） ---
try{
    $pdo->beginTransaction(); //[処理]:失敗したら全部取り消せる「下書きモード」

    //[親の保存]:分析セッション
    $stmt = $pdo->prepare("INSERT INTO analysis_sessions (full_text, ai_summary) VALUES(?,?)");
    $stmt -> execute([$input_text, $analysis["summary"]]);
    $parent_id = $pdo->lastInsertId();

    // [子の保存]:フレーズごとのループ
    foreach($analysis["phrases"] as $p){

         $labels = $p["labels"];

         $sql = "INSERT INTO analysis_phrases(parent_id, phrase_text,
                 is_p1, is_p2, is_p3, is_p4, is_p5, is_p6, is_p7,
                 is_n1, is_n2, is_n3, is_n4, is_n5, is_n6, is_n7) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)" ;
  
    $stmt_p = $pdo->prepare($sql);
   
    $stmt_p ->execute([
        $parent_id, $p["text"],
            in_array('p1', $labels) ? 1 : 0, in_array('p2', $labels) ? 1 : 0,
            in_array('p3', $labels) ? 1 : 0, in_array('p4', $labels) ? 1 : 0,
            in_array('p5', $labels) ? 1 : 0, in_array('p6', $labels) ? 1 : 0,
            in_array('p7', $labels) ? 1 : 0,
            in_array('n1', $labels) ? 1 : 0, in_array('n2', $labels) ? 1 : 0,
            in_array('n3', $labels) ? 1 : 0, in_array('n4', $labels) ? 1 : 0,
            in_array('n5', $labels) ? 1 : 0, in_array('n6', $labels) ? 1 : 0,
            in_array('n7', $labels) ? 1 : 0

    ]);
    }

    $pdo ->commit(); //[処理]:すべて成功！確定！
    echo json_encode(["status" => "success", "parent_id" => $parent_id, "data" => $analysis]);

}catch(Exception $e){
    $pdo->rollBack(); // [処理]：失敗したので無かったことにする
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}