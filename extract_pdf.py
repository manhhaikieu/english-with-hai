import sys
from pypdf import PdfReader

def extract():
    reader = PdfReader('1000_words.pdf')
    text = ""
    for page in reader.pages:
        text += page.extract_text() + "\n"
    
    with open('1000_words.txt', 'w', encoding='utf-8') as f:
        f.write(text)

if __name__ == '__main__':
    extract()
