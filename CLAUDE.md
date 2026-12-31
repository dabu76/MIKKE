# MIKKE 開発メモ（AI・開発者向け）

このリポジトリで作業するときに守る決まり。設計の正本は Notion「MIKKE｜プロダクト・システム設計」、決定の一覧は `docs/ADR.md`。

## CSS：リキッドレイアウト（ADR-015）

画面の幅が縮めば、文字・余白・幅も同じ割合で縮むようにする。仕組みは `frontend/src/app/styles/main.css` のルート設定だけに置く。

```css
:root {
  --design-sp: 375;     /* スマホのデザイン幅 */
  --design-pc: 1440;    /* PC のデザイン幅 */
  --root-max-sp: 20px;  /* スマホで大きくなりすぎない上限 */
  --root-min-pc: 13px;  /* PC で読めなくならない下限 */
  font-size: min(calc(16 / var(--design-sp) * 100vw), var(--root-max-sp));
}
@media (min-width: 768px) {
  :root {
    font-size: max(calc(16 / var(--design-pc) * 100vw), var(--root-min-pc));
  }
}
```

書くときのルール：

- **サイズは rem で書く**（文字・余白・幅・高さ・gap）。デザインの px 値は「÷16」で rem にする（例：24px → 1.5rem）。
- **px は使わない**。例外は線の太さ（border 1〜5px）、影、メディアクエリの境目（768px など）、上の上限・下限の値だけ。
- **コンポーネントで vw や clamp() を使って文字を伸び縮みさせない**。ルートですでに画面幅に比例しているので、二重にかかってしまう。高さに vh を使うのはよい。
- スマホと PC で大きさを変えたいときは `@media (min-width: 768px)` の中で rem の値を変える。
- 余白は `--gutter`（左右）と `--space-section`（区切りの間）を使う。値はスマホ・PC でルートが切り替える。
- 本文の1行の長さは `--reading-width`（42rem）まで。
- 記事の行を並べる一覧は `.row-grid`（幅に合わせて列が増える）を使う。
- 確認は 320 / 375 / 768 / 1024 / 1440 / 1920px の各幅で、横スクロールが出ないこと。

## その他の決まり

- 画面の文言は `frontend/src/shared/i18n/messages/` の ja・ko・en すべてに追加する。画面に言語切り替えボタンは置かない（ブラウザの言語で決める）。
- Google Places の写真・内容は保存しない。保存してよいのは place_id だけ。写真には撮影者を表示する。
- API キー・パスワード・接続文字列はコミットしない（`.env` / `.env.local` は Git 管理外）。
- DB の変更は新しいマイグレーションファイルで行う。
