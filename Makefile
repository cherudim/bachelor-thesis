all:
	pdflatex thesis.tex
	biber thesis
	pdflatex thesis.tex

clean:
	rm thesis.aux thesis.bbl thesis.blg thesis.bcf thesis.log thesis.pdf thesis.run.xml thesis.toc thesis.out