from pathlib import Path
import subprocess,sys
here=Path(__file__).resolve().parent
for command in [['python3',str(here/'endpoints.py')],['php',str(here/'database-checks.php')],['python3',str(here/'nfr19.py'),'--application-only']]:
 subprocess.run(command,check=True)
