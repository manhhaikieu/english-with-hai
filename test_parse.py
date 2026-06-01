import re

def parse():
    with open('1000_words.txt', 'r', encoding='utf-8') as f:
        lines = f.readlines()
        
    results = []
    # match number, english part, and vietnamese part
    # Vietnamese part usually starts with an uppercase letter and contains some Vietnamese characters
    viet_chars = "àáảãạăắằẳẵặâấầẩẫậđèéẻẽẹêếềểễệìíỉĩịòóỏõọôốồổỗộơớờởỡợùúủũụưứừửữựỳýỷỹỵ"
    viet_chars += viet_chars.upper()
    
    # Simple heuristic: The first uppercase letter after the first few words, or just look for the last punctuation of English.
    # Actually, in the sample: "1 Certainly! Dĩ nhiên" -> English ends with punctuation, then Space, then Uppercase.
    # "2 Gooding afternoon. Chào (buổi chiều)"
    # "4 Good luck Chúc may mắn"
    
    for line in lines:
        line = line.strip()
        if not line: continue
        match = re.match(r'^(\d+)\s+(.+)$', line)
        if match:
            num = match.group(1)
            rest = match.group(2)
            
            # Find the split point. 
            # It's usually the last occurrence of an English word before a Vietnamese word.
            # Let's search for the first character that has a Vietnamese tone mark, then trace back to the start of that word.
            # Or just use a regex: find the first uppercase letter that is followed by lowercase letters and at least one viet_char in the rest of the string?
            
            # Since the English part is English, it shouldn't contain Vietnamese tone marks.
            # Find first index of a char in viet_chars (excluding 'đ' maybe, but 'đ' is mostly Viet)
            # Actually, standard English doesn't have à, á, etc.
            first_viet_idx = -1
            for i, c in enumerate(rest):
                if c in "àáảãạăắằẳẵặâấầẩẫậèéẻẽẹêếềểễệìíỉĩịòóỏõọôốồổỗộơớờởỡợùúủũụưứừửữựỳýỷỹỵ":
                    first_viet_idx = i
                    break
            
            if first_viet_idx != -1:
                # trace back to the start of the word
                split_idx = first_viet_idx
                while split_idx > 0 and rest[split_idx-1] != ' ':
                    split_idx -= 1
                
                # Check if the character before this word is a space.
                # Actually, the Vietnamese translation could start with a word without tone marks, like "Chao", "Toi".
                # Let's just print the raw line and see if we can do something simpler.
                pass
            
            # Another heuristic: just split by 2 or more spaces?
            # "1 Certainly! Dĩ nhiên" -> only 1 space?
            # Let's see how many spaces.
            print(line)

if __name__ == '__main__':
    parse()
