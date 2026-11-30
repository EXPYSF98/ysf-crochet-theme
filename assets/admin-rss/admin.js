jQuery(document).ready(function($) {
	// One-click clipboard copy
	$(document).on('click', '.ysf-copy-btn', function(e) {
		e.preventDefault();
		var targetId = $(this).data('target');
		var textToCopy = '';

		if ($('#' + targetId).is('input, textarea')) {
			textToCopy = $('#' + targetId).val();
		} else {
			textToCopy = $('#' + targetId).text();
		}

		if (!textToCopy) {
			return;
		}

		copyToClipboard(textToCopy);
	});

	function copyToClipboard(text) {
		navigator.clipboard.writeText(text).then(function() {
			showToast(ysfRssData.copiedMsg || 'Copied to Clipboard!');
		}).catch(function() {
			var tempInput = $('<input>');
			$('body').append(tempInput);
			tempInput.val(text).select();
			document.execCommand('copy');
			tempInput.remove();
			showToast(ysfRssData.copiedMsg || 'Copied to Clipboard!');
		});
	}

	function showToast(message) {
		var $toast = $('#ysf-toast');
		if (!$toast.length) {
			$toast = $('<div id="ysf-toast" class="ysf-toast"></div>').appendTo('body');
		}
		$toast.text(message).addClass('show');
		setTimeout(function() {
			$toast.removeClass('show');
		}, 2500);
	}

	// =========================================================
	// API KEY MANAGEMENT (REGENERATE / SAVE CUSTOM KEY)
	// =========================================================
	var originalApiKey = $('#ysf-api-key').val();

	// Detect manual typing in API key input
	$('#ysf-api-key').on('input', function() {
		var currentVal = $(this).val().trim();
		if (currentVal !== originalApiKey && currentVal.length >= 8) {
			$('#ysf-save-custom-key-btn').show();
		} else {
			$('#ysf-save-custom-key-btn').hide();
		}
	});

	// Regenerate Key Click
	$('#ysf-regenerate-key-btn').on('click', function(e) {
		e.preventDefault();
		if (!confirm('Are you sure you want to regenerate your Secret API Key? If you have active n8n workflows using this key, you will need to update them.')) {
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: ysfRssData.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'ysf_rss_update_api_key',
				sub_action: 'regenerate',
				nonce: ysfRssData.nonce
			},
			success: function(resp) {
				$btn.prop('disabled', false);
				if (resp && resp.success && resp.data) {
					var newKey = resp.data.api_key;
					$('#ysf-api-key').val(newKey);
					$('#ysf-api-key-preview').text(newKey);
					$('.ysf-api-key-text').text(newKey);
					originalApiKey = newKey;
					$('#ysf-save-custom-key-btn').hide();
					showToast(resp.data.message || 'New API Key generated!');
				} else {
					alert(resp.data && resp.data.message ? resp.data.message : 'Failed to regenerate key.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert('Server error while regenerating key.');
			}
		});
	});

	// Save Custom Key Click
	$('#ysf-save-custom-key-btn').on('click', function(e) {
		e.preventDefault();
		var customKey = $('#ysf-api-key').val().trim();
		if (customKey.length < 8) {
			alert('Key must be at least 8 characters long.');
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true);

		$.ajax({
			url: ysfRssData.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'ysf_rss_update_api_key',
				sub_action: 'save_custom',
				new_key: customKey,
				nonce: ysfRssData.nonce
			},
			success: function(resp) {
				$btn.prop('disabled', false);
				if (resp && resp.success && resp.data) {
					originalApiKey = customKey;
					$('#ysf-api-key-preview').text(customKey);
					$('.ysf-api-key-text').text(customKey);
					$('#ysf-save-custom-key-btn').hide();
					showToast(resp.data.message || 'API Key saved!');
				} else {
					alert(resp.data && resp.data.message ? resp.data.message : 'Failed to save key.');
				}
			},
			error: function() {
				$btn.prop('disabled', false);
				alert('Server error while saving key.');
			}
		});
	});


	// =========================================================
	// SAFE BATCH EXPORTER LOGIC (FOR 10,000+ POSTS)
	// =========================================================
	var exportCancelled = false;
	var exportedCategoriesData = {}; // { "Frühstück": [ { id, title, url }, ... ], ... }
	var totalArticlesToFetch = 0;
	var totalArticlesFetchedSoFar = 0;

	// Toggle Select All Categories
	$('#ysf-export-select-all').on('change', function() {
		var isChecked = $(this).is(':checked');
		$('.ysf-export-cat-cb').prop('checked', isChecked);
		updateSelectedCatsCount();
	});

	$('.ysf-export-cat-cb').on('change', function() {
		updateSelectedCatsCount();
	});

	function updateSelectedCatsCount() {
		var checkedCount = $('.ysf-export-cat-cb:checked').length;
		var totalCount = $('.ysf-export-cat-cb').length;
		$('#ysf-selected-cats-count').text(checkedCount + ' of ' + totalCount + ' selected');
		$('#ysf-export-select-all').prop('checked', checkedCount === totalCount);
	}

	// Start Export Click
	$('#ysf-start-export-btn').on('click', function(e) {
		e.preventDefault();
		var selectedCats = [];

		$('.ysf-export-cat-cb:checked').each(function() {
			selectedCats.push({
				id: parseInt($(this).val(), 10),
				name: $(this).data('name'),
				count: parseInt($(this).data('count'), 10) || 0
			});
		});

		if (selectedCats.length === 0) {
			alert('Please select at least one category to export.');
			return;
		}

		var batchSize = parseInt($('#ysf-batch-size').val(), 10) || 250;
		var delayMs = parseInt($('#ysf-batch-delay').val(), 10) || 50;

		// Calculate total
		totalArticlesToFetch = 0;
		selectedCats.forEach(function(c) {
			totalArticlesToFetch += c.count;
		});

		// Reset state
		exportCancelled = false;
		exportedCategoriesData = {};
		totalArticlesFetchedSoFar = 0;

		// UI update
		$('#ysf-start-export-btn').prop('disabled', true).hide();
		$('#ysf-cancel-export-btn').show();
		$('#ysf-export-download-area').hide();
		$('#ysf-export-progress-container').show();
		$('#ysf-export-log-box').empty();
		$('#ysf-cur-total').text(totalArticlesToFetch.toLocaleString());
		$('#ysf-cur-fetched').text('0');
		$('#ysf-progress-bar-fill').css('width', '0%').removeClass('is-success');
		$('#ysf-progress-pct').text('0%');

		addLog('[START] Starting Safe Batch Export: ' + selectedCats.length + ' categories, ~' + totalArticlesToFetch.toLocaleString() + ' total posts.');
		addLog('[CONFIG] Batch Size: ' + batchSize + ' posts/request | Cooling Delay: ' + delayMs + 'ms');

		// Run process sequentially
		processNextCategory(selectedCats, 0, batchSize, delayMs);
	});

	// Cancel Export
	$('#ysf-cancel-export-btn').on('click', function(e) {
		e.preventDefault();
		if (confirm('Are you sure you want to stop the export? Partially fetched posts will still be available for download.')) {
			exportCancelled = true;
			addLog('[CANCELLED] Export cancelled by user.');
			finishExport(true);
		}
	});

	function processNextCategory(catList, catIndex, batchSize, delayMs) {
		if (exportCancelled) {
			finishExport(true);
			return;
		}

		if (catIndex >= catList.length) {
			// All categories complete!
			finishExport(false);
			return;
		}

		var currentCat = catList[catIndex];
		exportedCategoriesData[currentCat.name] = [];

		$('#ysf-cur-cat-name').text(currentCat.name + ' (#' + (catIndex + 1) + ' of ' + catList.length + ')');
		$('#ysf-cur-state').text('Fetching ' + currentCat.name);
		$('#ysf-progress-status-text').text('Processing category: ' + currentCat.name);
		addLog('[CATEGORY] Starting category [' + currentCat.name + '] (~' + currentCat.count.toLocaleString() + ' posts)...');

		fetchCategoryBatch(currentCat, 0, batchSize, delayMs, function() {
			processNextCategory(catList, catIndex + 1, batchSize, delayMs);
		});
	}

	function fetchCategoryBatch(cat, offset, batchSize, delayMs, onCatComplete) {
		if (exportCancelled) {
			onCatComplete();
			return;
		}

		$.ajax({
			url: ysfRssData.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'ysf_rss_export_batch',
				nonce: ysfRssData.nonce,
				cat_id: cat.id,
				offset: offset,
				limit: batchSize
			},
			success: function(res) {
				if (exportCancelled) {
					onCatComplete();
					return;
				}

				if (res.success && res.data) {
					var items = res.data.items || [];
					exportedCategoriesData[cat.name] = exportedCategoriesData[cat.name].concat(items);
					totalArticlesFetchedSoFar += items.length;

					// Update progress
					var pct = 0;
					if (totalArticlesToFetch > 0) {
						pct = Math.min(100, Math.round((totalArticlesFetchedSoFar / totalArticlesToFetch) * 100));
					}
					$('#ysf-progress-bar-fill').css('width', pct + '%');
					$('#ysf-progress-pct').text(pct + '%');
					$('#ysf-cur-fetched').text(totalArticlesFetchedSoFar.toLocaleString());

					addLog('  [OK] Fetched batch: ' + items.length + ' links (Category total: ' + exportedCategoriesData[cat.name].length.toLocaleString() + ')');

					if (res.data.has_more && items.length > 0) {
						// Continue next batch after delay
						setTimeout(function() {
							fetchCategoryBatch(cat, res.data.next, batchSize, delayMs, onCatComplete);
						}, delayMs);
					} else {
						addLog('[SUCCESS] Finished category [' + cat.name + ']: ' + exportedCategoriesData[cat.name].length.toLocaleString() + ' total articles.');
						setTimeout(onCatComplete, delayMs);
					}
				} else {
					addLog('[ERROR] Server error on category ' + cat.name + ': ' + (res.data ? res.data.message : 'Unknown error'));
					onCatComplete();
				}
			},
			error: function(xhr, status, error) {
				addLog('[ERROR] HTTP request failed: ' + error + '. Retrying in 1.5s...');
				setTimeout(function() {
					if (!exportCancelled) {
						fetchCategoryBatch(cat, offset, batchSize, delayMs, onCatComplete);
					}
				}, 1500);
			}
		});
	}

	function finishExport(wasCancelled) {
		$('#ysf-start-export-btn').prop('disabled', false).show();
		$('#ysf-cancel-export-btn').hide();

		if (!wasCancelled) {
			$('#ysf-progress-bar-fill').css('width', '100%').addClass('is-success');
			$('#ysf-progress-pct').text('100%');
			$('#ysf-progress-status-text').text('Export complete!');
			$('#ysf-cur-state').text('Completed');
			addLog('[COMPLETE] All categories successfully fetched! Total articles: ' + totalArticlesFetchedSoFar.toLocaleString());
		}

		$('#ysf-download-summary-label').text('Successfully fetched ' + totalArticlesFetchedSoFar.toLocaleString() + ' articles ready for download.');
		$('#ysf-export-download-area').fadeIn();
	}

	function addLog(msg) {
		var $box = $('#ysf-export-log-box');
		var time = new Date().toLocaleTimeString();
		var line = $('<div>').text('[' + time + '] ' + msg);
		$box.append(line);
		$box.scrollTop($box[0].scrollHeight);
	}

	// =========================================================
	// FILE GENERATORS: EXCEL (MULTI-TAB) & CSV
	// =========================================================

	// 1. Download Excel (.xls with Tabs per Category)
	$('#ysf-download-excel-btn').on('click', function(e) {
		e.preventDefault();
		var xml = generateExcelXML(exportedCategoriesData);
		var blob = new Blob([xml], { type: 'application/vnd.ms-excel;charset=utf-8' });
		triggerDownload(blob, 'wordpress-articles-by-category.xls');
	});

	// 2. Download CSV (Single flat file with Category, Title, URL)
	$('#ysf-download-csv-btn').on('click', function(e) {
		e.preventDefault();
		var csv = generateCSV(exportedCategoriesData);
		var blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
		triggerDownload(blob, 'wordpress-articles-by-category.csv');
	});

	// 3. Copy All URLs to clipboard
	$('#ysf-copy-all-links-btn').on('click', function(e) {
		e.preventDefault();
		var allLinks = [];
		for (var catName in exportedCategoriesData) {
			var items = exportedCategoriesData[catName] || [];
			items.forEach(function(it) {
				if (it.url) allLinks.push(it.url);
			});
		}
		if (allLinks.length === 0) {
			alert('No links to copy.');
			return;
		}
		copyToClipboard(allLinks.join("\n"));
		showToast('Copied ' + allLinks.length.toLocaleString() + ' URLs to clipboard!');
	});

	function escapeXml(str) {
		if (!str) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&apos;');
	}

	// Multi-Worksheet SpreadsheetML XML (opens natively in Excel and Google Sheets with tabs!)
	function generateExcelXML(data) {
		var xml = '<?xml version="1.0" encoding="UTF-8"?>\n' +
			'<?mso-application progid="Excel.Sheet"?>\n' +
			'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"\n' +
			' xmlns:o="urn:schemas-microsoft-com:office:office"\n' +
			' xmlns:x="urn:schemas-microsoft-com:office:excel"\n' +
			' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"\n' +
			' xmlns:html="http://www.w3.org/TR/REC-html40">\n' +
			' <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">\n' +
			'  <Author>YSF RSS Pro</Author>\n' +
			'  <Created>' + new Date().toISOString() + '</Created>\n' +
			' </DocumentProperties>\n' +
			' <Styles>\n' +
			'  <Style ss:ID="Default" ss:Name="Normal">\n' +
			'   <Alignment ss:Vertical="Bottom"/>\n' +
			'   <Borders/>\n' +
			'   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>\n' +
			'  </Style>\n' +
			'  <Style ss:ID="Header">\n' +
			'   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>\n' +
			'   <Interior ss:Color="#F3F4F6" ss:Pattern="Solid"/>\n' +
			'   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>\n' +
			'  </Style>\n' +
			'  <Style ss:ID="Link">\n' +
			'   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#1155CC" ss:Underline="Single"/>\n' +
			'  </Style>\n' +
			' </Styles>\n';

		for (var catName in data) {
			var safeSheetName = catName.replace(/[\/\\?*:\[\]]/g, '').substring(0, 31) || 'Category';
			var items = data[catName] || [];

			xml += ' <Worksheet ss:Name="' + escapeXml(safeSheetName) + '">\n' +
				'  <Table ss:DefaultRowHeight="20">\n' +
				'   <Column ss:Width="450"/>\n' +
				'   <Row ss:StyleID="Header">\n' +
				'    <Cell><Data ss:Type="String">' + escapeXml(catName) + '</Data></Cell>\n' +
				'   </Row>\n';

			for (var i = 0; i < items.length; i++) {
				var url = items[i].url || '';
				xml += '   <Row>\n' +
					'    <Cell ss:StyleID="Link" ss:HRef="' + escapeXml(url) + '"><Data ss:Type="String">' + escapeXml(url) + '</Data></Cell>\n' +
					'   </Row>\n';
			}

			xml += '  </Table>\n' +
				' </Worksheet>\n';
		}

		xml += '</Workbook>';
		return xml;
	}

	function generateCSV(data) {
		var rows = [];
		rows.push(['Category', 'Article Title', 'Article Link']);

		for (var catName in data) {
			var items = data[catName] || [];
			for (var i = 0; i < items.length; i++) {
				var title = items[i].title || '';
				var url = items[i].url || '';
				rows.push([catName, title, url]);
			}
		}

		return rows.map(function(r) {
			return r.map(function(val) {
				return '"' + String(val).replace(/"/g, '""') + '"';
			}).join(',');
		}).join('\r\n');
	}

	function triggerDownload(blob, filename) {
		var link = document.createElement('a');
		link.href = URL.createObjectURL(blob);
		link.download = filename;
		document.body.appendChild(link);
		link.click();
		setTimeout(function() {
			document.body.removeChild(link);
			URL.revokeObjectURL(link.href);
		}, 200);
	}
});
