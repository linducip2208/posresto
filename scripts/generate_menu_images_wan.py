#!/usr/bin/env python3
"""Generate foto MENU MASAKAN POS Resto via Wan 2.1 T2V 1.3B (single-frame still).
Usage:
  python scripts/generate_menu_images_wan.py              # generate 16 hidangan yg belum ada
  python scripts/generate_menu_images_wan.py --limit 1    # test 1 dulu
  python scripts/generate_menu_images_wan.py --force      # regenerate semua
Output: public/products/<slug>.jpg (MASUK GIT) + kolom products.image diisi
'products/<slug>.jpg' oleh seeder/backfill. Resumable: skip file yg sudah ada.
"""
import argparse, hashlib, json, os, sys, time, uuid, urllib.request, subprocess

COMFY = os.environ.get("COMFYUI_URL", "http://127.0.0.1:8188")
DIFFUSION = "wan2.1_t2v_1.3B_fp16.safetensors"
T5 = "umt5-xxl-enc-fp8_e4m3fn.safetensors"
VAE = "wan_2.1_vae.safetensors"
W, H, FRAMES, STEPS, CFG, SHIFT = 768, 768, 1, 12, 6.0, 5.0
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUTDIR = os.path.join(ROOT, "public", "products")
PROGRESS = os.path.join(ROOT, "public", "products", "_progress_wan.json")

# slug -> (nama Indonesia, deskripsi visual Inggris utk prompt)
DISHES = {
    "nasi-goreng-spesial": ("Nasi Goreng Spesial",
        "Indonesian nasi goreng fried rice portion spread flat on plate with sunny-side-up "
        "fried egg on top, prawn crackers, sliced cucumber and tomato, fried shallots"),
    "mie-goreng-jawa": ("Mie Goreng Jawa",
        "Javanese stir-fried yellow noodles with shredded chicken, cabbage, egg ribbons, "
        "fried shallots, served on ceramic plate"),
    "ayam-geprek": ("Ayam Geprek",
        "Indonesian smashed crispy fried chicken topped with bright red sambal chili, "
        "steamed white rice, fresh cucumber and lettuce on the side"),
    "ayam-bakar-madu": ("Ayam Bakar Madu",
        "glossy honey-glazed grilled chicken quarter with char marks, steamed rice, "
        "sambal in small bowl, fresh basil and cucumber"),
    "nasi-ayam-lalapan": ("Nasi Ayam Lalapan",
        "Indonesian fried chicken with steamed rice, fresh raw vegetables lalapan, "
        "sambal terasi, fried tofu and tempeh"),
    "soto-ayam": ("Soto Ayam",
        "Indonesian yellow turmeric chicken soup with shredded chicken, rice vermicelli, "
        "boiled egg halves, fried shallots, celery leaves, served in white bowl with spoon"),
    "rawon-sapi": ("Rawon Sapi",
        "Indonesian black beef soup with tender beef chunks, bean sprouts, boiled salted egg, "
        "fried shallots, served in white bowl"),
    "capcay-ayam": ("Capcay Ayam",
        "Indonesian stir-fried mixed vegetables with chicken slices, cauliflower, carrot, "
        "greens in glossy savory sauce on white plate"),
    "es-teh-manis": ("Es Teh Manis",
        "tall glass of Indonesian sweet iced tea with ice cubes and condensation drops, "
        "amber color, clean studio look"),
    "teh-hangat": ("Teh Hangat",
        "glass cup of hot Indonesian tea with gentle steam rising, warm amber color"),
    "kopi-tubruk": ("Kopi Tubruk",
        "traditional Indonesian black coffee in small glass cup with coffee grounds settled, "
        "dark rich color, gentle steam"),
    "kopi-susu-gula-aren": ("Kopi Susu Gula Aren",
        "layered iced palm-sugar milk coffee in tall glass, dark espresso over creamy milk "
        "with palm sugar gradient, ice cubes"),
    "es-jeruk-peras": ("Es Jeruk Peras",
        "fresh squeezed orange juice over ice in tall glass, vibrant orange, orange slice garnish"),
    "jus-alpukat": ("Jus Alpukat",
        "creamy Indonesian avocado juice with chocolate drizzle swirl in tall glass, "
        "pale green color"),
    "pisang-goreng-coklat-keju": ("Pisang Goreng Coklat Keju",
        "Indonesian fried banana fritters drizzled with chocolate sauce and grated cheese "
        "shavings, golden crispy, stacked on plate"),
    "kentang-goreng": ("Kentang Goreng",
        "golden crispy french fries in paper-lined basket with small ketchup mayo dips"),
}

NEG = ("blurry, deformed, broken, hands, people, text, watermark, logo, words, letters, "
       "dark moody background, wooden table, outdoor, low quality, distorted, cropped, "
       "multiple dishes, cutlery clutter, moving, motion blur")

def build_prompt(name: str, desc: str) -> str:
    return (f"appetizing professional food photography of {desc}, "
            f"served naturally on a round white ceramic plate, realistic restaurant portion, "
            f"flat natural plating, NOT stacked, NOT tower-shaped, single dish only, "
            f"centered full view, ultra sharp focus, "
            f"warm bright restaurant lighting, soft natural shadow, "
            f"clean light background, commercial restaurant menu photo, high detail")

def wan_workflow(prompt: str, seed: int) -> dict:
    return {
        "1": {"class_type": "WanVideoModelLoader", "inputs": {
            "model": DIFFUSION, "base_precision": "fp16",
            "quantization": "disabled", "load_device": "offload_device"}},
        "2": {"class_type": "LoadWanVideoT5TextEncoder", "inputs": {
            "model_name": T5, "precision": "bf16"}},
        "3": {"class_type": "WanVideoVAELoader", "inputs": {"model_name": VAE, "precision": "bf16"}},
        "4": {"class_type": "WanVideoTextEncode", "inputs": {
            "positive_prompt": prompt, "negative_prompt": NEG, "t5": ["2", 0]}},
        "5": {"class_type": "WanVideoEmptyEmbeds", "inputs": {
            "width": W, "height": H, "num_frames": FRAMES}},
        "6": {"class_type": "WanVideoSampler", "inputs": {
            "model": ["1", 0], "image_embeds": ["5", 0], "text_embeds": ["4", 0],
            "steps": STEPS, "cfg": CFG, "shift": SHIFT, "seed": seed,
            "force_offload": True, "scheduler": "unipc", "riflex_freq_index": 0}},
        "7": {"class_type": "WanVideoDecode", "inputs": {
            "vae": ["3", 0], "samples": ["6", 0],
            "enable_vae_tiling": False, "tile_x": 272, "tile_y": 272,
            "tile_stride_x": 144, "tile_stride_y": 128}},
        "8": {"class_type": "SaveImage", "inputs": {
            "images": ["7", 0], "filename_prefix": "posresto/wan-menu"}},
    }

def comfy_generate(prompt: str, seed: int) -> dict:
    wf = wan_workflow(prompt, seed)
    cid = str(uuid.uuid4())
    data = json.dumps({"prompt": wf, "client_id": cid}).encode()
    req = urllib.request.Request(f"{COMFY}/prompt", data=data, headers={"Content-Type": "application/json"})
    r = json.loads(urllib.request.urlopen(req, timeout=15).read())
    pid = r["prompt_id"]
    for _ in range(120):
        time.sleep(5)
        h = json.loads(urllib.request.urlopen(f"{COMFY}/history/{pid}", timeout=15).read())
        if pid in h:
            node_hist = h[pid]
            if node_hist.get("status", {}).get("completed") is False or "error" in node_hist.get("status", {}):
                raise RuntimeError(f"ComfyUI error: {node_hist['status']}")
            if node_hist.get("outputs"):
                out = node_hist["outputs"]["8"]["images"][0]
                return out
    raise RuntimeError(f"timeout prompt {pid}")

def download_image(info: dict) -> bytes:
    q = f"filename={info['filename']}&subfolder={info.get('subfolder','')}&type={info.get('type','output')}"
    return urllib.request.urlopen(f"{COMFY}/view?{q}", timeout=30).read()

def seed_for(slug: str) -> int:
    # Ganti salt bila hasil kurang cocok lalu regenerate file itu (hapus dulu).
    salt = {"nasi-goreng-spesial": 777001}.get(slug, 0)
    h = hashlib.md5((slug + str(salt)).encode()).hexdigest()[:8]
    return int(h, 16) % (2**31 - 1)

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--limit", type=int, default=0)
    ap.add_argument("--force", action="store_true")
    args = ap.parse_args()

    os.makedirs(OUTDIR, exist_ok=True)
    try:
        from PIL import Image
        import io
        has_pil = True
    except ImportError:
        has_pil = False

    items = list(DISHES.items())
    missing = [s for s in items if not os.path.exists(os.path.join(OUTDIR, f"{s[0]}.jpg"))]
    rest = [s for s in items if s not in missing]
    queue = (missing + rest)
    if args.limit:
        queue = queue[:args.limit]
    print(f"Total antrian: {len(queue)} hidangan -> {OUTDIR} (Wan 1-frame {W}x{H}, {STEPS} steps)")

    done, fail, skip = 0, 0, 0
    t0 = time.time()
    for i, (slug, (name, desc)) in enumerate(queue, 1):
        dest = os.path.join(OUTDIR, f"{slug}.jpg")
        if os.path.exists(dest) and not args.force:
            skip += 1
            continue
        try:
            info = comfy_generate(build_prompt(name, desc), seed_for(slug))
            raw = download_image(info)
            if has_pil:
                im = Image.open(io.BytesIO(raw)).convert("RGB")
                im.save(dest, "JPEG", quality=88)
            else:
                open(dest, "wb").write(raw)
            done += 1
            el = time.time() - t0
            print(f"[{i}/{len(queue)}] OK {slug} ({el/max(done,1):.1f}s/gbr, {el/60:.1f} mnt total)", flush=True)
        except Exception as e:
            fail += 1
            print(f"[{i}/{len(queue)}] FAIL {slug}: {e}", flush=True)
        try:
            json.dump({"done": done, "fail": fail, "skip": skip, "total": len(queue)},
                      open(PROGRESS, "w"))
        except Exception:
            pass
    print(f"Selesai: ok={done} skip={skip} fail={fail} waktu={(time.time()-t0)/60:.1f} mnt")

if __name__ == "__main__":
    main()
