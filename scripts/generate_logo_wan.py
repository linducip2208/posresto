#!/usr/bin/env python3
"""Generate logo-mark POS Resto via Wan 2.1 (icon saja, TANPA teks),
lalu composite teks presisi via PIL. Output: logo-posresto (assets+brand).
Usage: python scripts/generate_logo_wan.py [--force]
"""
import json, os, sys, time, uuid, urllib.request

COMFY = os.environ.get("COMFYUI_URL", "http://127.0.0.1:8188")
DIFFUSION = "wan2.1_t2v_1.3B_fp16.safetensors"
T5 = "umt5-xxl-enc-fp8_e4m3fn.safetensors"
VAE = "wan_2.1_vae.safetensors"
W, H, FRAMES, STEPS, CFG, SHIFT = 768, 768, 1, 14, 6.0, 5.0
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TMP = os.path.join(ROOT, "public", "products", "_logo_mark_raw.jpg")

PROMPT = ("minimalist mobile app icon logo, bold rounded geometric letter P mark "
          "fused with a restaurant serving cloche dome silhouette, flat vector style, "
          "vivid indigo blue gradient to bright sky blue with one small orange accent bar, "
          "perfectly centered, isolated on pure white background, crisp clean edges, "
          "professional tech startup logo, no text")
NEG = ("text, words, letters, watermark, logo text, dark background, photo, realistic, "
       "3d render, blurry, distorted, multiple icons, hands, people, low quality")

def wan_workflow(prompt, seed):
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
            "images": ["7", 0], "filename_prefix": "posresto/wan-logo"}},
    }

def comfy_generate(prompt, seed):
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
            st = h[pid]
            if st.get("status", {}).get("completed") is False or "error" in st.get("status", {}):
                raise RuntimeError(f"ComfyUI error: {st['status']}")
            if st.get("outputs"):
                return st["outputs"]["8"]["images"][0]
    raise RuntimeError(f"timeout prompt {pid}")

def download_image(info):
    q = f"filename={info['filename']}&subfolder={info.get('subfolder','')}&type={info.get('type','output')}"
    return urllib.request.urlopen(f"{COMFY}/view?{q}", timeout=30).read()

def main():
    force = "--force" in sys.argv
    if os.path.exists(TMP) and not force:
        print("mark sudah ada, pakai --force untuk regenerate:", TMP)
        return
    info = comfy_generate(PROMPT, 424201)
    open(TMP, "wb").write(download_image(info))
    print("OK mark:", TMP)

if __name__ == "__main__":
    main()
