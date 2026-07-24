<style>
/* ── Image Upload Widget ── */
.img-upload-widget { width: 100%; }

.iuw-drop {
  border: 2px dashed var(--border, #ddd);
  border-radius: 10px;
  padding: 32px 20px;
  text-align: center;
  cursor: pointer;
  transition: border-color .2s, background .2s;
  background: var(--bg, #f9f9f9);
}
.iuw-drop:hover, .iuw-drop.drag-over {
  border-color: var(--blue, #3a86ff);
  background: rgba(58,134,255,.05);
}
.iuw-drop i { font-size: 2rem; color: var(--blue, #3a86ff); margin-bottom: 8px; display: block; }
.iuw-drop p { font-size: 0.85rem; color: var(--muted, #888); margin-bottom: 8px; }
.iuw-browse-btn {
  display: inline-block;
  padding: 7px 18px;
  background: var(--blue, #3a86ff);
  color: #fff;
  border-radius: 6px;
  font-size: 0.83rem;
  font-weight: 600;
  cursor: pointer;
  margin-bottom: 8px;
}
.iuw-browse-btn:hover { opacity: .88; }
.iuw-hint { font-size: 0.75rem; color: var(--muted, #aaa); margin-top: 4px; }

.iuw-preview {
  position: relative;
  display: inline-block;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid var(--border, #ddd);
  max-width: 100%;
}
.iuw-preview img {
  display: block;
  max-height: 180px;
  max-width: 100%;
  object-fit: cover;
}
.iuw-remove {
  position: absolute;
  top: 6px; right: 6px;
  background: rgba(0,0,0,.6);
  color: #fff;
  border: none;
  border-radius: 50%;
  width: 26px; height: 26px;
  cursor: pointer;
  font-size: 0.75rem;
  display: flex; align-items: center; justify-content: center;
}
.iuw-remove:hover { background: #e63946; }

.iuw-progress {
  margin-top: 10px;
  background: var(--border, #eee);
  border-radius: 100px;
  overflow: hidden;
  height: 6px;
  position: relative;
}
.iuw-progress-bar {
  height: 100%;
  background: linear-gradient(90deg, #3a86ff, #6a4c93);
  width: 0%;
  transition: width .2s;
  border-radius: 100px;
}
#iuwProgressText {
  display: block;
  font-size: 0.78rem;
  color: var(--muted, #888);
  margin-top: 4px;
  text-align: center;
}
.iuw-error {
  background: #fee2e2;
  color: #991b1b;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 0.83rem;
  margin-top: 8px;
}
</style>
