import os
import struct
import zlib

def create_png(width, height, color):
    # PNG Header
    header = b'\x89PNG\r\n\x1a\n'
    
    # IHDR Chunk
    ihdr_data = struct.pack('>IIBBBBB', width, height, 8, 2, 0, 0, 0)
    ihdr_crc = zlib.crc32(b'IHDR' + ihdr_data)
    ihdr = struct.pack('>I', len(ihdr_data)) + b'IHDR' + ihdr_data + struct.pack('>I', ihdr_crc)
    
    # IDAT Chunk (Image Data)
    # Simple solid color
    raw_data = b''
    for y in range(height):
        raw_data += b'\x00' # Filter type 0 (None)
        for x in range(width):
            raw_data += color # RGB
            
    compressed_data = zlib.compress(raw_data)
    idat_crc = zlib.crc32(b'IDAT' + compressed_data)
    idat = struct.pack('>I', len(compressed_data)) + b'IDAT' + compressed_data + struct.pack('>I', idat_crc)
    
    # IEND Chunk
    iend_crc = zlib.crc32(b'IEND')
    iend = struct.pack('>I', 0) + b'IEND' + struct.pack('>I', iend_crc)
    
    return header + ihdr + idat + iend

# Blue color
blue = b'\x00\x00\xFF'

if not os.path.exists('icons'):
    os.makedirs('icons')

# Create icons
sizes = [16, 48, 128]
for size in sizes:
    with open(f'icons/icon{size}.png', 'wb') as f:
        f.write(create_png(size, size, blue))
        print(f'Created icons/icon{size}.png')
